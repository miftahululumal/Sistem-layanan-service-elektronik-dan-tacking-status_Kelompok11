<?php

namespace App\Http\Requests;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfflineOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('order.create-offline');
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255', 'regex:/^[\\pL\\pN\\s.,\'\\-\\/&()]+$/u'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'string', 'regex:/^[0-9+\\-\\s()]{8,20}$/'],
            'customer_email' => ['nullable', 'email:rfc', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'device_id' => ['nullable', 'integer', 'exists:devices,id'],
            'category_id' => ['required_without:device_id', 'nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'brand_id' => ['nullable', function ($attribute, $value, $fail) {
                if ($value === null || $value === '' || $value === 'other') {
                    return;
                }
                if (! ctype_digit((string) $value) || ! Brand::whereKey($value)->where('is_active', true)->exists()) {
                    $fail('Merek yang dipilih tidak valid.');

                    return;
                }
                if (! $this->filled('device_id') && ! Brand::allowedForCategory($value, $this->input('category_id'))) {
                    $fail('Merek tidak sesuai dengan kategori perangkat yang dipilih.');
                }
            }],
            'brand_other' => [
                Rule::requiredIf(fn () => $this->input('brand_id') === 'other' && ! $this->filled('device_id')),
                'nullable', 'string', 'min:2', 'max:100',
                'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u',
            ],
            'model' => ['required_without:device_id', 'nullable', 'string', 'max:150', 'regex:/^[\\pL\\pN\\s.,\'\\-\\/&()]+$/u'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'device_description' => ['nullable', 'string', 'max:1000'],
            'service_type_id' => ['required', 'integer', Rule::exists('service_types', 'id')->where('is_active', true)],
            'complaint' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=8000,max_height=8000'],
        ];
    }
}
