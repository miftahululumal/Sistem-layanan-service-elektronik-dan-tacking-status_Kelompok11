<?php

namespace Tests\Feature;

use App\Enums\PaymentChannelType;
use App\Enums\Role;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\PaymentChannel;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\ServiceOrderService;
use App\Support\Codes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMasterAndChannelDeleteTest extends TestCase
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

    public function test_admin_pages_render_edit_toggle_and_delete_buttons(): void
    {
        $admin = $this->makeUser(Role::Admin, 'admin@test.id');
        Category::create(['name' => 'Laptop', 'is_active' => true]);
        Brand::create(['name' => 'Asus', 'is_active' => true]);
        ServiceType::create(['name' => 'Ganti Layar', 'base_price' => 100000, 'is_active' => true]);
        PaymentChannel::create(['type' => PaymentChannelType::Bank, 'name' => 'BCA', 'account_name' => 'Toko', 'account_number' => '123456', 'is_active' => true, 'sort_order' => 1]);

        foreach (['admin.categories.index', 'admin.brands.index', 'admin.service-types.index', 'admin.payment-channels.index'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertOk()
                ->assertSee('Ubah')
                ->assertSee('Nonaktifkan')
                ->assertSee('Hapus');
        }
    }

    public function test_admin_can_delete_unused_master_data_and_payment_channel_with_qr(): void
    {
        Storage::fake('local');
        $admin = $this->makeUser(Role::Admin, 'admin@test.id');

        $cat = Category::create(['name' => 'Kamera', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Canon', 'is_active' => true]);
        $brand->categories()->attach($cat->id);
        $svc = ServiceType::create(['name' => 'Bersih Sensor', 'base_price' => 50000, 'is_active' => true]);

        Storage::disk()->put('payment-channels/qris.png', 'qr-bytes');
        $ch = PaymentChannel::create([
            'type' => PaymentChannelType::Qris,
            'name' => 'QRIS Toko',
            'qr_path' => 'payment-channels/qris.png',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand->id))->assertRedirect();
        $this->assertDatabaseMissing('brands', ['id' => $brand->id]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat->id))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);

        $this->actingAs($admin)->delete(route('admin.service-types.destroy', $svc->id))->assertRedirect();
        $this->assertDatabaseMissing('service_types', ['id' => $svc->id]);

        $this->actingAs($admin)->delete(route('admin.payment-channels.destroy', $ch))->assertRedirect();
        $this->assertDatabaseMissing('payment_channels', ['id' => $ch->id]);
        Storage::disk()->assertMissing('payment-channels/qris.png');
    }

    public function test_in_use_master_data_cannot_be_deleted_and_customer_is_forbidden(): void
    {
        $admin = $this->makeUser(Role::Admin, 'admin@test.id');
        $customer = $this->makeUser(Role::Customer, 'cust@test.id');

        $cat = Category::create(['name' => 'Laptop', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Lenovo', 'is_active' => true]);
        $svc = ServiceType::create(['name' => 'Servis Total', 'base_price' => 150000, 'is_active' => true]);

        $device = $customer->customer->devices()->create([
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'model' => 'ThinkPad',
        ]);
        app(ServiceOrderService::class)->createOnline($customer, [
            'device_id' => $device->id,
            'service_type_id' => $svc->id,
            'complaint' => 'Mati total',
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $cat->id))->assertSessionHasErrors('delete');
        $this->actingAs($admin)->delete(route('admin.brands.destroy', $brand->id))->assertSessionHasErrors('delete');
        $this->actingAs($admin)->delete(route('admin.service-types.destroy', $svc->id))->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('categories', ['id' => $cat->id]);
        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
        $this->assertDatabaseHas('service_types', ['id' => $svc->id]);

        $this->actingAs($customer)->delete(route('admin.categories.destroy', $cat->id))->assertForbidden();
    }
}
