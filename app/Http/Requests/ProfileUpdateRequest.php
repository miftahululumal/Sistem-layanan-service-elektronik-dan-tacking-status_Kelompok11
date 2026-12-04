<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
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
        $email = ['required', 'string', 'email:rfc', 'max:255', Rule::unique(User::class)->ignore($this->user()->id)];
        if ($this->user()->role === Role::Customer) {
            $email[] = 'regex:'.RegisterRequest::GMAIL_REGEX;        // pelanggan wajib Gmail (admin/teknisi/owner bebas)
        }

        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u'],
            'email' => $email,
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/', function ($attribute, $value, $fail) {
                $n = \App\Support\Phone::normalize($value);
                $me = $this->user()->id;
                if (\App\Models\Customer::whereNotNull('user_id')->where('user_id', '!=', $me)->where('phone_normalized', $n)->exists()
                    || \App\Models\Technician::where('user_id', '!=', $me)->where('phone_normalized', $n)->exists()) {
                    $fail('Nomor telepon sudah dipakai akun lain.');
                }
            }],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['email.regex' => 'Email pelanggan harus berakhiran @gmail.com (contoh: nama@gmail.com).'];
    }
}
