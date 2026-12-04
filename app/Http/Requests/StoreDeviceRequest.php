<?php

namespace App\Http\Requests;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('device.manage-own');
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            // angka = merek dari daftar aktif (harus sesuai kategori), "other" = isi sendiri lewat brand_other
            'brand_id' => ['nullable', function ($attribute, $value, $fail) {
                if ($value === null || $value === '' || $value === 'other') {
                    return;
                }
                if (! ctype_digit((string) $value) || ! Brand::whereKey($value)->where('is_active', true)->exists()) {
                    $fail('Merek yang dipilih tidak valid.');

                    return;
                }
                if (! Brand::allowedForCategory($value, $this->input('category_id'))) {
                    $fail('Merek tidak sesuai dengan kategori perangkat yang dipilih.');
                }
            }],
            'brand_other' => [
                Rule::requiredIf(fn () => $this->input('brand_id') === 'other'),
                'nullable', 'string', 'min:2', 'max:100',
                'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u',
            ],
            'model' => ['required', 'string', 'max:150', 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u'],
            'serial_number' => ['nullable', 'string', 'max:150', 'regex:/^[A-Za-z0-9\-_.\/ ]+$/'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['brand_other' => 'merek lainnya', 'brand_id' => 'merek'];
    }

    /** Data siap simpan: pilihan "Lainnya" sudah diubah menjadi brand_id. */
    public function deviceData(): array
    {
        $d = $this->validated();
        $d['brand_id'] = Brand::resolveId($d['brand_id'] ?? null, $d['brand_other'] ?? null, $d['category_id'] ?? null);
        unset($d['brand_other']);

        return $d;
    }
}
