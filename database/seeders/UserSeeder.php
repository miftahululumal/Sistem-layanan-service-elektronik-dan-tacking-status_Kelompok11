<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Customer;
use App\Models\Technician;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const PASSWORD = 'Password#123';

    public function run(): void
    {
        $this->user('Administrator', 'admin@eservice.test', Role::Admin);
        $this->user('Pak Owner', 'owner@eservice.test', Role::Owner);

        foreach ([['Budi Teknisi', 'teknisi1@eservice.test', 'Laptop & PC', '081200000001'], ['Sari Teknisi', 'teknisi2@eservice.test', 'TV, Audio & Printer', '081200000002']] as [$n, $e, $sp, $ph]) {
            $u = $this->user($n, $e, Role::Technician);
            if (! $u->technician) {
                $t = new Technician(['technician_code' => Codes::placeholder(), 'specialization' => $sp, 'phone' => $ph]);
                $t->user_id = $u->id;
                $t->save();
                Codes::assign($t, 'TEC-', 'technician_code');
            }
        }

        foreach ([['Andi Pelanggan', 'pelanggan1@eservice.test', '081300000001'], ['Dewi Pelanggan', 'pelanggan2@eservice.test', '081300000002']] as [$n, $e, $ph]) {
            $u = $this->user($n, $e, Role::Customer);
            if (! $u->customer) {
                $c = new Customer(['customer_code' => Codes::placeholder(), 'name' => $n, 'phone' => $ph, 'email' => $e, 'address' => 'Pamekasan, Jawa Timur']);
                $c->user_id = $u->id;
                $c->save();
                Codes::assign($c, 'CUS-', 'customer_code');
            }
        }
    }

    private function user(string $name, string $email, Role $role): User
    {
        $u = User::where('email', $email)->first();
        if ($u) {
            return $u;
        }
        $u = new User(['name' => $name, 'email' => $email, 'password' => self::PASSWORD]);
        $u->role = $role;
        $u->is_active = true;
        $u->email_verified_at = now();
        $u->save();

        return $u;
    }
}
