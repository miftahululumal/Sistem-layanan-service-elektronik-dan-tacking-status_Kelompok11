<?php

namespace App\Http\Controllers\Admin;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends MasterController
{
    protected function model(): string
    {
        return Brand::class;
    }

    protected function meta(): array
    {
        return ['title' => 'Merek', 'route' => 'brands', 'fields' => ['name' => ['label' => 'Nama', 'type' => 'text']]];
    }

    protected function rules(?Model $record): array
    {
        return ['name' => ['required', 'string', 'max:100', 'regex:/^[\pL\pN\s.,\'\-\/&()]+$/u', Rule::unique('brands', 'name')->ignore($record?->id)]];
    }

    protected function inUseMessage(Model $record): ?string
    {
        return $record->devices()->exists()
            ? 'Merek tidak dapat dihapus karena masih digunakan oleh perangkat. Nonaktifkan saja jika tidak ingin tampil.'
            : null;
    }

    private function categoryRules(): array
    {
        return [
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
        ];
    }

    public function index(Request $request)
    {
        $items = Brand::with('categories:id,name')
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', '%'.addcslashes($t, '%_\\').'%'))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.master.index', [
            'items' => $items,
            'meta' => $this->meta(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules(null) + $this->categoryRules());
        $brand = Brand::create(['name' => $d['name'], 'is_active' => true]);
        $brand->categories()->sync($d['category_ids'] ?? []);

        return back()->with('status', 'Merek berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $brand = Brand::findOrFail($id);
        $d = $request->validate($this->rules($brand) + $this->categoryRules());
        $brand->update(['name' => $d['name']]);
        $brand->categories()->sync($d['category_ids'] ?? []);

        return back()->with('status', 'Merek berhasil diperbarui.');
    }
}
