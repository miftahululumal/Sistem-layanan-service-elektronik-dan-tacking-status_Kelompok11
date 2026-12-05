<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CategoryController extends MasterController
{
    protected function model(): string
    {
        return Category::class;
    }

    protected function meta(): array
    {
        return ['title' => 'Kategori', 'route' => 'categories', 'fields' => ['name' => ['label' => 'Nama', 'type' => 'text'], 'description' => ['label' => 'Deskripsi', 'type' => 'text']]];
    }

    protected function rules(?Model $record): array
    {
        return ['name' => ['required', 'string', 'max:100', 'regex:/^[\\pL\\pN\\s.,\'\\-\\/&()]+$/u', Rule::unique('categories', 'name')->ignore($record?->id)], 'description' => ['nullable', 'string', 'max:500']];
    }

    protected function inUseMessage(Model $record): ?string
    {
        return $record->devices()->exists()
            ? 'Kategori tidak dapat dihapus karena masih digunakan oleh perangkat. Nonaktifkan saja jika tidak ingin tampil.'
            : null;
    }
}
