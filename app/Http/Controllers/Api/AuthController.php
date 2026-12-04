<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\Role;
use App\Http\Requests\RegisterRequest;
use App\Models\Customer;
use App\Models\User;
use App\Support\Codes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = new User($request->only('name', 'email', 'password'));
            $user->role = Role::Customer;     // selalu customer
            $user->is_active = true;
            $user->save();

            $c = new Customer(['customer_code' => Codes::placeholder(), 'name' => $request->name, 'phone' => $request->phone, 'email' => $request->email, 'address' => $request->address]);
            $c->user_id = $user->id;
            $c->save();
            Codes::assign($c, 'CUS-', 'customer_code');

            return $user;
        });

        return response()->json($this->tokenPayload($user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', strtolower($data['email']))->first();

        // pesan seragam + Hash::check selalu dijalankan => tidak ada user enumeration / timing leak
        $ok = Hash::check($data['password'], $user?->password ?? '$2y$12$MqDjB2O58u9.aduvw7Lbt.JGbtBr9sVZ1lgCS3DU.sxYwGKkezOzi');
        if (! $user || ! $ok || ! $user->is_active) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        return response()->json($this->tokenPayload($user));
    }

    public function me(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json(['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role->value, 'permissions' => $u->role->permissions()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }

    private function tokenPayload(User $user): array
    {
        $token = $user->createToken('api', [$user->role->value], now()->addDays(config('app.api_token_days')));

        return [
            'token_type' => 'Bearer',
            'access_token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role->value],
        ];
    }
}
