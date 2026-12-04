<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\User;
use App\Services\ServiceOrderService;
use App\Support\Codes;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProgressPaymentRulesTest extends TestCase
{
    use RefreshDatabase;

    private function user(Role $role, string $email): User
    {
        $u = new User(['name' => ucfirst($role->value).' '.$email, 'email' => $email, 'password' => 'Password#123']);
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

    private function tech(string $email, string $phone): Technician
    {
        $u = $this->user(Role::Technician, $email);
        $t = new Technician(['technician_code' => Codes::placeholder(), 'phone' => $phone]);
        $t->user_id = $u->id;
        $t->save();

        return $t->fresh(['user']);
    }

    private function inspectingOrder(User $customer, Technician $tech, User $admin): ServiceOrder
    {
        $this->seed(MasterDataSeeder::class);
        $svc = app(ServiceOrderService::class);
        $device = $customer->customer->devices()->create(['category_id' => 1, 'model' => 'Test']);
        $o = $svc->createOnline($customer, ['device_id' => $device->id, 'service_type_id' => 1, 'complaint' => 'Tidak menyala sama sekali.']);
        $svc->changeStatus($o, ServiceStatus::Accepted, $admin);
        $svc->assign($o->fresh(), $tech, $admin);
        $svc->changeStatus($o->fresh(), ServiceStatus::Inspecting, $tech->user);

        return $o->fresh();
    }

    public function test_diagnosis_can_only_be_filled_once(): void
    {
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $t1 = $this->tech('t1@test.id', '081200000001');
        $o = $this->inspectingOrder($this->user(Role::Customer, 'c@test.id'), $t1, $admin);
        $svc = app(ServiceOrderService::class);

        $svc->addDiagnostic($o, $t1, ['diagnosis' => 'Power supply rusak.']);

        $this->expectException(ValidationException::class);
        $svc->addDiagnostic($o->fresh(), $t1, ['diagnosis' => 'Diisi lagi.']);
    }

    public function test_reassigning_technician_keeps_diagnosis_and_leaves_a_history_note(): void
    {
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $t1 = $this->tech('t1@test.id', '081200000001');
        $t2 = $this->tech('t2@test.id', '081200000002');
        $o = $this->inspectingOrder($this->user(Role::Customer, 'c@test.id'), $t1, $admin);
        $svc = app(ServiceOrderService::class);
        $svc->addDiagnostic($o, $t1, ['diagnosis' => 'Power supply rusak.']);

        $svc->assign($o->fresh(), $t2, $admin, 'Teknisi pertama berhalangan.');
        $o = $o->fresh();

        $this->assertSame(ServiceStatus::Inspecting, $o->current_status);                 // status tidak berubah
        $this->assertSame(1, $o->diagnostics()->count());                                 // diagnosis tetap
        $this->assertSame($t2->id, $o->activeAssignment->technician_id);
        $this->assertTrue($o->histories->contains(fn ($h) => str_contains((string) $h->description, 'Teknisi diganti')));
        $this->assertTrue(Gate::forUser($t2->user)->allows('work', $o));                  // teknisi baru melanjutkan
        $this->assertTrue(Gate::forUser($t1->user)->denies('work', $o));                  // teknisi lama tidak lagi
    }

    public function test_admin_can_no_longer_set_final_cost_new_estimate_or_record_payment(): void
    {
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $t1 = $this->tech('t1@test.id', '081200000001');
        $o = $this->inspectingOrder($this->user(Role::Customer, 'c@test.id'), $t1, $admin);

        $this->actingAs($admin)->post('/admin/service-orders/'.$o->ticket_number.'/final-cost', ['final_cost' => 1000, 'reason' => 'x'])->assertNotFound();
        $this->actingAs($admin)->post('/admin/service-orders/'.$o->ticket_number.'/estimates', ['labor_cost' => 1000])->assertNotFound();
        $this->actingAs($admin)->post('/admin/service-orders/'.$o->ticket_number.'/payments', ['amount' => 1000])->assertNotFound();
    }

    public function test_bills_page_lists_only_unpaid_orders_with_final_cost(): void
    {
        $admin = $this->user(Role::Admin, 'adm@test.id');
        $t1 = $this->tech('t1@test.id', '081200000001');
        $c = $this->user(Role::Customer, 'c@test.id');
        $o = $this->inspectingOrder($c, $t1, $admin);

        $this->actingAs($c)->get(route('customer.bills.index'))->assertOk()->assertDontSee($o->ticket_number);   // belum ada biaya final

        $o->update(['final_cost' => '100000.00']);
        $this->actingAs($c)->get(route('customer.bills.index'))->assertOk()->assertSee($o->ticket_number);
        $this->actingAs($c)->get(route('customer.payments.index'))->assertOk();
    }

    public function test_customer_can_write_their_own_service_type(): void
    {
        $c = $this->user(Role::Customer, 'c@test.id');
        $this->seed(MasterDataSeeder::class);
        $device = $c->customer->devices()->create(['category_id' => 1, 'model' => 'Test']);

        $this->actingAs($c)->post(route('customer.service-orders.store'), [
            'device_id' => $device->id, 'service_type_id' => 'other', 'service_other' => 'Ganti engsel laptop',
            'complaint' => 'Engsel laptop patah di sisi kiri.',
        ])->assertSessionHasNoErrors();

        $type = ServiceType::where('name', 'Ganti engsel laptop')->first();
        $this->assertNotNull($type);
        $this->assertFalse($type->is_active);                                            // tidak mengotori daftar pelanggan lain
        $this->assertSame($type->id, ServiceOrder::first()->service_type_id);
    }

    public function test_service_other_is_required_when_other_is_chosen(): void
    {
        $c = $this->user(Role::Customer, 'c@test.id');
        $this->seed(MasterDataSeeder::class);
        $device = $c->customer->devices()->create(['category_id' => 1, 'model' => 'Test']);

        $this->actingAs($c)->post(route('customer.service-orders.store'), [
            'device_id' => $device->id, 'service_type_id' => 'other', 'complaint' => 'Engsel laptop patah di sisi kiri.',
        ])->assertSessionHasErrors('service_other');
    }
}
