<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /** Gmail: 6-30 karakter huruf/angka/titik, tanpa titik berurutan, tanpa "+" (alias ganda). */
    public const GMAIL_REGEX = '/^(?!.*\.\.)[a-z0-9][a-z0-9.]{4,28}[a-z0-9]@gmail\.com$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u'],
            'email' => ['required', 'string', 'max:255', 'email:rfc', 'regex:'.self::GMAIL_REGEX, 'unique:'.User::class],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', function ($attribute, $value, $fail) {
                $n = \App\Support\Phone::normalize($value);
                if (\App\Models\Customer::whereNotNull('user_id')->where('phone_normalized', $n)->exists()
                    || \App\Models\Technician::where('phone_normalized', $n)->exists()) {
                    $fail('Nomor telepon sudah dipakai akun lain.');
                }
            }],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return ['email.regex' => 'Email harus berakhiran @gmail.com (contoh: nama@gmail.com), minimal 6 karakter sebelum @gmail.com, dan tidak boleh memakai tanda +.'];
    }
}
