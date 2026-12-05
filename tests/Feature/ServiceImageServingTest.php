<?php

namespace Tests\Feature;

use App\Enums\ImageType;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\ServiceImage;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\ImageService;
use App\Services\ServiceOrderService;
use App\Support\Codes;
use Aws\Handler\GuzzleV6\GuzzleHandler;
use Database\Seeders\MasterDataSeeder;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ServiceImageServingTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role, string $email): User
    {
        $u = new User(['name' => ucfirst($role->value), 'email' => $email, 'password' => 'Password#123']);
        $u->role = $role;
        $u->is_active = true;
        $u->save();

        if ($role === Role::Customer) {
            $c = new Customer(['customer_code' => Codes::placeholder(), 'name' => 'Cust', 'phone' => '081234567890', 'email' => $email]);
            $c->user_id = $u->id;
            $c->save();
        }

        return $u->fresh();
    }

    private function makeOrder(User $customer): ServiceOrder
    {
        $this->seed(MasterDataSeeder::class);
        $device = $customer->customer->devices()->create(['category_id' => 1, 'model' => 'Test Device']);

        return app(ServiceOrderService::class)->createOnline($customer, [
            'device_id' => $device->id,
            'service_type_id' => 1,
            'complaint' => 'Layar tidak menyala.',
        ]);
    }

    public function test_uploaded_service_image_can_be_viewed_by_authorized_users(): void
    {
        Storage::fake('local');
        $owner = $this->makeUser(Role::Customer, 'owner@test.id');
        $other = $this->makeUser(Role::Customer, 'other@test.id');
        $admin = $this->makeUser(Role::Admin, 'admin@test.id');
        $order = $this->makeOrder($owner);

        $file = UploadedFile::fake()->image('foto.png', 100, 100);
        $this->actingAs($admin)->post(route('images.store', $order), [
            'image' => $file,
            'image_type' => ImageType::Before->value,
            'caption' => 'Kondisi awal',
        ])->assertRedirect();

        $img = ServiceImage::firstOrFail();
        Storage::disk('local')->assertExists($img->image_path);

        $res = $this->actingAs($owner)->get(route('images.show', $img->id));
        $res->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)->get(route('images.show', $img->id))->assertOk();
        $this->actingAs($other)->get(route('images.show', $img->id))->assertForbidden();
    }

    public function test_missing_or_unreadable_storage_object_returns_404_instead_of_500(): void
    {
        Storage::fake('local');
        $owner = $this->makeUser(Role::Customer, 'owner2@test.id');
        $order = $this->makeOrder($owner);

        $img = $order->images()->create([
            'uploaded_by' => $owner->id,
            'image_path' => 'service-images/'.$order->id.'/missing.jpg',
            'image_type' => ImageType::Before,
            'caption' => 'Hilang',
        ]);

        // File tidak ada di storage -> harus 404, bukan 500
        $this->actingAs($owner)->get(route('images.show', $img->id))->assertNotFound();

        // Simulasi error S3 saat membaca objek -> tetap 404, bukan 500
        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('get')->once()->with($img->image_path)->andThrow(new \RuntimeException('S3 error'));
        Storage::shouldReceive('disk')->once()->withNoArgs()->andReturn($disk);

        $this->actingAs($owner)->get(route('images.show', $img->id))->assertNotFound();
    }

    public function test_failed_storage_write_throws_instead_of_creating_broken_database_record(): void
    {
        $owner = $this->makeUser(Role::Customer, 'owner3@test.id');
        $order = $this->makeOrder($owner);

        $disk = Mockery::mock(Filesystem::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->once()->withNoArgs()->andReturn($disk);

        $this->expectException(\RuntimeException::class);

        app(ImageService::class)->store(
            $order,
            UploadedFile::fake()->image('fail.jpg', 50, 50),
            $owner,
            ImageType::Before,
            'Test'
        );
    }

    public function test_jpeg_upload_is_stored_and_served(): void
    {
        Storage::fake('local');
        $owner = $this->makeUser(Role::Customer, 'owner4@test.id');
        $order = $this->makeOrder($owner);

        $img = app(ImageService::class)->store(
            $order,
            UploadedFile::fake()->image('photo.jpg', 120, 90),
            $owner,
            ImageType::Before,
            'Foto JPEG'
        );

        Storage::disk('local')->assertExists($img->image_path);
        $this->actingAs($owner)->get(route('images.show', $img->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_s3_driver_omits_acl_header_when_omit_acl_is_enabled(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Psr7Response(200, ['ETag' => '"ok"'])]));
        $stack->push(Middleware::history($history));

        config([
            'filesystems.disks.s3' => [
                'driver' => 's3',
                'key' => 'key',
                'secret' => 'secret',
                'region' => 'ap-southeast-1',
                'bucket' => 'bucket',
                'endpoint' => 'https://example.storage.supabase.co/storage/v1/s3',
                'use_path_style_endpoint' => true,
                'omit_acl' => true,
                'request_checksum_calculation' => 'when_required',
                'response_checksum_validation' => 'when_required',
                'http_handler' => new GuzzleHandler(new Client(['handler' => $stack])),
                'throw' => true,
            ],
        ]);

        Storage::purge('s3');
        $this->assertTrue(Storage::disk('s3')->put('service-images/1/a.jpg', 'bytes'));
        $this->assertCount(1, $history);
        $this->assertFalse($history[0]['request']->hasHeader('x-amz-acl'));
    }

    public function test_s3_driver_with_endpoint_and_missing_credentials_fails_fast(): void
    {
        config([
            'filesystems.disks.s3' => [
                'driver' => 's3',
                'key' => null,
                'secret' => null,
                'region' => 'ap-southeast-1',
                'bucket' => 'bucket',
                'endpoint' => 'https://example.storage.supabase.co/storage/v1/s3',
            ],
        ]);

        Storage::purge('s3');
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('AWS_ACCESS_KEY_ID');
        Storage::disk('s3');
    }
}
