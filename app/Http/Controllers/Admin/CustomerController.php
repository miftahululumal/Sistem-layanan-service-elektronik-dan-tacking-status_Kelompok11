<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\Role;
use App\Models\Customer;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    private function rules(?Customer $c = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^[\\pL\\pN\\s.,\'\\-\\/&()]+$/u'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\\-\\s()]{8,20}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function index(Request $request)
    {
        return view('admin.customers.index', [
            'customers' => Customer::with('user:id,email')->withCount('serviceOrders')
                ->search($request->query('q'))->latest()->paginate(12)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request)
    {
        $c = Customer::create($request->validate($this->rules()) + ['customer_code' => Codes::placeholder()]);
        Codes::assign($c, 'CUS-', 'customer_code');

        return redirect()->route('admin.customers.edit', $c)->with('status', 'Pelanggan offline (tanpa akun) berhasil dibuat.');
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.form', ['customer' => $customer->load('user:id,name,email')]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($request->validate($this->rules($customer)));

        return back()->with('status', 'Data pelanggan diperbarui.');
    }

    /** Hubungkan profil offline ke akun customer (setelah admin memverifikasi identitas). */
    public function linkUser(Request $request, Customer $customer)
    {
        $data = $request->validate(['email' => ['required', 'email', Rule::exists('users', 'email')->where('role', Role::Customer->value)]]);
        $user = User::where('email', $data['email'])->firstOrFail();

        if ($customer->user_id) {
            return back()->withErrors(['email' => 'Profil ini sudah terhubung ke sebuah akun.']);
        }
        if (Customer::where('user_id', $user->id)->exists()) {
            return back()->withErrors(['email' => 'Akun tersebut sudah terhubung ke profil pelanggan lain.']);
        }

        $customer->user_id = $user->id;
        $customer->save();

        return back()->with('status', "Profil dihubungkan ke akun {$user->email}.");
    }
}
