<?php

namespace App\Http\Requests;

use App\Models\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('order.create-online');
    }

    public function rules(): array
    {
        return [
            // perangkat HARUS milik customer yang login (anti-IDOR)
            'device_id' => ['required', 'integer', Rule::exists('devices', 'id')->where('customer_id', $this->user()->customer?->id ?? 0)],
            // angka = jenis layanan aktif, "other" = pelanggan menulis sendiri lewat service_other
            'service_type_id' => ['required', function ($attribute, $value, $fail) {
                if ($value === 'other') {
                    return;
                }
                if (! ctype_digit((string) $value) || ! ServiceType::whereKey($value)->where('is_active', true)->exists()) {
                    $fail('Jenis layanan yang dipilih tidak valid.');
                }
            }],
            'service_other' => [
                Rule::requiredIf(fn () => $this->input('service_type_id') === 'other'),
                'nullable', 'string', 'min:3', 'max:100',
                'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u',
            ],
            'complaint' => ['required', 'string', 'min:10', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }

    public function attributes(): array
    {
        return ['service_type_id' => 'jenis layanan', 'service_other' => 'jenis layanan / kerusakan'];
    }

    /**
     * Data tervalidasi dengan pilihan "Lainnya" sudah diubah menjadi service_type_id,
     * sehingga controller web maupun API yang memakai validated() otomatis benar.
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        if (($data['service_type_id'] ?? null) === 'other') {
            $data['service_type_id'] = ServiceType::resolveId('other', $data['service_other'] ?? null);
        }
        unset($data['service_other']);

        return $key === null ? $data : data_get($data, $key, $default);
    }
}
