<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Services\ServiceOrderService;
use App\Support\Codes;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role, string $email): User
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

    private function order(User $customer): ServiceOrder
    {
        $this->seed(MasterDataSeeder::class);
        $device = $customer->customer->devices()->create(['category_id' => 1, 'model' => 'Test']);
        $o = app(ServiceOrderService::class)->createOnline($customer, ['device_id' => $device->id, 'service_type_id' => 1, 'complaint' => 'Tidak menyala sama sekali.']);
        $o->update(['final_cost' => '100000.00']);

        return $o->fresh();
    }

    private function bank(): PaymentChannel
    {
        return PaymentChannel::create(['type' => 'bank', 'name' => 'BCA', 'account_name' => 'Toko Elektronik', 'account_number' => '1234567890']);
    }

    /** Gambar PNG kecil unik (warna berbeda => isi file berbeda). */
    private function proof(int $shade = 10): UploadedFile
    {
        $im = imagecreatetruecolor(40, 40);
        imagefill($im, 0, 0, imagecolorallocate($im, $shade, 120, 200));
        ob_start();
        imagepng($im);
        $bytes = (string) ob_get_clean();

        return UploadedFile::fake()->createWithContent('bukti-'.$shade.'.png', $bytes);
    }

    private function payload(PaymentChannel $ch, array $over = []): array
    {
        return array_merge(['payment_channel_id' => $ch->id, 'amount' => 100000, 'sender_name' => 'Budi Santoso', 'proof' => $this->proof()], $over);
    }

    private function submit(User $u, ServiceOrder $o, array $data)
    {
        return $this->actingAs($u)->post(route('customer.payments.proof', $o), $data);
    }

    public function test_customer_submits_proof_and_it_waits_for_admin(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $o = $this->order($u);

        $this->submit($u, $o, $this->payload($this->bank()))->assertSessionHasNoErrors()->assertRedirect(route('customer.tracking.show', $o));

        $p = Payment::first();
        $this->assertSame(PaymentStatus::Pending, $p->payment_status);
        $this->assertNotNull($p->proof_path);
        Storage::disk('local')->assertExists($p->proof_path);
        $this->assertFalse($o->fresh()->isPaidOff());          // belum dianggap lunas sebelum admin menerima
    }

    public function test_same_proof_file_cannot_be_reused(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $o = $this->order($u);
        $ch = $this->bank();

        $this->submit($u, $o, $this->payload($ch, ['amount' => 40000]))->assertSessionHasNoErrors();
        $this->submit($u, $o, $this->payload($ch, ['amount' => 40000]))->assertSessionHasErrors('proof');   // file identik

        $this->assertSame(1, Payment::count());
    }

    public function test_amount_above_remaining_balance_is_rejected(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $o = $this->order($u);

        $this->submit($u, $o, $this->payload($this->bank(), ['amount' => 150000]))->assertSessionHasErrors('amount');
        $this->assertSame(0, Payment::count());
    }

    public function test_pay_at_store_is_a_confirmation_that_admin_must_approve(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $o = $this->order($u);
        $cash = PaymentChannel::where('type', 'cash')->first();

        // tanpa bukti & tanpa nominal: cukup konfirmasi
        $this->actingAs($u)->post(route('customer.payments.proof', $o), ['payment_channel_id' => $cash->id])->assertSessionHasNoErrors();

        $p = Payment::first();
        $this->assertSame(PaymentStatus::Pending, $p->payment_status);
        $this->assertNull($p->proof_path);
        $this->assertSame('cash', $p->payment_method->value);
        $this->assertEquals(100000, (int) $p->amount);
        $this->assertFalse($o->fresh()->isPaidOff());                 // belum lunas sebelum admin menyetujui

        $this->actingAs($admin)->post(route('admin.payments.approve', $p))->assertRedirect();
        $this->assertTrue($o->fresh()->isPaidOff());
    }

    public function test_admin_can_approve_and_order_becomes_paid_off(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $o = $this->order($u);
        $this->submit($u, $o, $this->payload($this->bank()));
        $p = Payment::first();

        $this->actingAs($admin)->post(route('admin.payments.approve', $p))->assertRedirect(route('admin.payments.index'));

        $this->assertSame(PaymentStatus::Paid, $p->fresh()->payment_status);
        $this->assertSame($admin->id, $p->fresh()->reviewed_by);
        $this->assertTrue($o->fresh()->isPaidOff());

        // diproses dua kali tidak boleh lolos
        $this->actingAs($admin)->post(route('admin.payments.approve', $p))->assertSessionHasErrors('payment');
    }

    public function test_admin_can_reject_with_reason_and_customer_can_resubmit(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $o = $this->order($u);
        $ch = $this->bank();
        $this->submit($u, $o, $this->payload($ch));
        $p = Payment::first();

        $this->actingAs($admin)->post(route('admin.payments.reject', $p), ['reason' => 'Dana belum masuk ke rekening.']);

        $this->assertSame(PaymentStatus::Failed, $p->fresh()->payment_status);
        $this->assertSame('Dana belum masuk ke rekening.', $p->fresh()->reject_reason);
        $this->assertFalse($o->fresh()->isPaidOff());

        $this->submit($u, $o, $this->payload($ch, ['proof' => $this->proof(200)]))->assertSessionHasNoErrors();   // boleh kirim ulang
        $this->assertSame(2, Payment::count());
    }

    public function test_reject_requires_a_reason(): void
    {
        Storage::fake('local');
        $u = $this->user(Role::Customer, 'a@test.id');
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $o = $this->order($u);
        $this->submit($u, $o, $this->payload($this->bank()));

        $this->actingAs($admin)->post(route('admin.payments.reject', Payment::first()), ['reason' => ''])->assertSessionHasErrors('reason');
    }

    public function test_only_owner_of_proof_and_staff_can_view_the_file(): void
    {
        Storage::fake('local');
        $a = $this->user(Role::Customer, 'a@test.id');
        $b = $this->user(Role::Customer, 'b@test.id');
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $o = $this->order($a);
        $this->submit($a, $o, $this->payload($this->bank()));
        $p = Payment::first();

        $this->actingAs($a)->get(route('files.payment-proof', $p->id))->assertOk();
        $this->actingAs($admin)->get(route('files.payment-proof', $p->id))->assertOk();
        $this->actingAs($b)->get(route('files.payment-proof', $p->id))->assertNotFound();   // pelanggan lain: tidak bocor
    }

    public function test_customer_cannot_use_admin_payment_pages(): void
    {
        $u = $this->user(Role::Customer, 'a@test.id');

        $this->actingAs($u)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($u)->get(route('admin.payment-channels.index'))->assertForbidden();
    }

    public function test_other_customer_cannot_submit_proof_for_someone_elses_ticket(): void
    {
        Storage::fake('local');
        $a = $this->user(Role::Customer, 'a@test.id');
        $b = $this->user(Role::Customer, 'b@test.id');
        $o = $this->order($a);

        $this->submit($b, $o, $this->payload($this->bank()))->assertNotFound();
    }
}
