<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\Role;
use App\Models\Technician;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TechnicianController extends Controller
{
    public function index()
    {
        return view('admin.technicians.index', [
            'technicians' => Technician::with('user')->withCount(['assignments as active_count' => fn ($q) => $q->where('assignment_status', 'active')])->latest()->paginate(12),
        ]);
    }

    public function create()
    {
        return view('admin.technicians.form', ['technician' => new Technician]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\\pL\\pN\\s.,\'\\-]+$/u'],
            'email' => ['required', 'email:rfc', 'lowercase', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'phone' => ['required', 'string', 'regex:/^[0-9+\\-\\s()]{8,20}$/'],
            'specialization' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($d) {
            $u = new User(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password']]);
            $u->role = Role::Technician;
            $u->is_active = true;
            $u->save();

            $t = new Technician(['technician_code' => Codes::placeholder(), 'specialization' => $d['specialization'] ?? null, 'phone' => $d['phone']]);
            $t->user_id = $u->id;
            $t->save();
            Codes::assign($t, 'TEC-', 'technician_code');
        });

        return redirect()->route('admin.technicians.index')->with('status', 'Teknisi berhasil dibuat.');
    }

    public function edit(Technician $technician)
    {
        return view('admin.technicians.form', ['technician' => $technician->load('user')]);
    }

    public function update(Request $request, Technician $technician)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[\\pL\\pN\\s.,\'\\-]+$/u'],
            'email' => ['required', 'email:rfc', 'lowercase', 'max:255', Rule::unique('users', 'email')->ignore($technician->user_id)],
            'password' => ['nullable', Password::defaults()],
            'phone' => ['required', 'string', 'regex:/^[0-9+\\-\\s()]{8,20}$/'],
            'specialization' => ['nullable', 'string', 'max:255'],
            'availability' => ['required', 'in:available,busy,off'],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($d, $technician) {
            $u = $technician->user;
            $u->name = $d['name'];
            $u->email = $d['email'];
            $u->is_active = (bool) $d['is_active'];
            if (! empty($d['password'])) {
                $u->password = $d['password'];
            }
            $u->save();
            if (! $u->is_active) {
                $u->tokens()->delete();
            }
            $technician->update(['phone' => $d['phone'], 'specialization' => $d['specialization'] ?? null, 'availability' => $d['availability']]);
        });

        return redirect()->route('admin.technicians.index')->with('status', 'Data teknisi diperbarui.');
    }
}
