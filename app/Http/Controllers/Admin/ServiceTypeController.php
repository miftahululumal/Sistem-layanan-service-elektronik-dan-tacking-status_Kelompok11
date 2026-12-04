<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ServiceTypeController extends MasterController
{
    protected function model(): string
    {
        return ServiceType::class;
    }

    protected function meta(): array
    {
        return ['title' => 'Jenis Layanan', 'route' => 'service-types', 'fields' => ['name' => ['label' => 'Nama', 'type' => 'text'], 'base_price' => ['label' => 'Harga Dasar (Rp)', 'type' => 'number'], 'description' => ['label' => 'Deskripsi', 'type' => 'text']]];
    }

    protected function rules(?Model $record): array
    {
        return ['name' => ['required', 'string', 'max:120', 'regex:/^[\\pL\\pN\\s.,\'\\-\\/&()]+$/u', Rule::unique('service_types', 'name')->ignore($record?->id)], 'base_price' => ['required', 'numeric', 'min:0', 'max:999999999'], 'description' => ['nullable', 'string', 'max:500']];
    }
}
