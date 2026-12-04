<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Technician;
use App\Models\User;
use App\Services\ServiceOrderService;
use App\Support\Codes;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityRbacTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(Role $role, string $email): User
    {
        $u = new User(['name' => ucfirst($role->value), 'email' => $email, 'password' => 'Password#123']);
        $u->role = $role;
        $u->is_active = true;
        $u->save();

        if ($role === Role::Customer) {
            $c = new Customer(['customer_code' => Codes::placeholder(), 'name' => $u->name, 'phone' => '081234567890', 'email' => $email]);
            $c->user_id = $u->id;
            $c->save();
        }
        if ($role === Role::Technician) {
            $t = new Technician(['technician_code' => Codes::placeholder(), 'phone' => '081234567890']);
            $t->user_id = $u->id;
            $t->save();
        }

        return $u->fresh();
    }

    private function orderFor(User $customer)
    {
        $this->seed(MasterDataSeeder::class);
        $device = $customer->customer->devices()->create(['category_id' => 1, 'model' => 'Test Model']);

        return app(ServiceOrderService::class)->createOnline($customer, [
            'device_id' => $device->id, 'service_type_id' => 1, 'complaint' => 'Perangkat tidak menyala sama sekali.',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_admin_area(): void
    {
        $this->actingAs($this->makeUser(Role::Customer, 'c@test.id'))->get('/admin')->assertForbidden();
    }

    public function test_register_always_creates_customer_even_if_role_is_posted(): void
    {
        $this->post('/register', [
            'name' => 'Hacker', 'email' => 'h@test.id', 'phone' => '081234567890',
            'password' => 'Password#123', 'password_confirmation' => 'Password#123', 'role' => 'admin', 'is_active' => 1,
        ])->assertRedirect();

        $this->assertSame(Role::Customer, User::where('email', 'h@test.id')->first()->role);
    }

    public function test_idor_customer_cannot_see_other_customers_ticket(): void
    {
        $a = $this->makeUser(Role::Customer, 'a@test.id');
        $b = $this->makeUser(Role::Customer, 'b@test.id');
        $order = $this->orderFor($a);

        $this->actingAs($a)->get(route('customer.tracking.show', $order))->assertOk();
        $this->actingAs($b)->get(route('customer.tracking.show', $order))->assertNotFound();
    }

    public function test_technician_cannot_open_unassigned_order(): void
    {
        $order = $this->orderFor($this->makeUser(Role::Customer, 'a@test.id'));
        $tech = $this->makeUser(Role::Technician, 't@test.id');

        $this->actingAs($tech)->get(route('technician.tasks.show', $order))->assertForbidden();
    }

    public function test_api_requires_token_and_scopes_data_per_role(): void
    {
        $a = $this->makeUser(Role::Customer, 'a@test.id');
        $b = $this->makeUser(Role::Customer, 'b@test.id');
        $order = $this->orderFor($a);

        $this->getJson('/api/v1/orders')->assertUnauthorized();

        $tokenB = $this->postJson('/api/v1/auth/login', ['email' => 'b@test.id', 'password' => 'Password#123'])->json('access_token');
        $this->withToken($tokenB)->getJson('/api/v1/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($tokenB)->getJson('/api/v1/orders/'.$order->ticket_number)->assertForbidden();
    }
}
