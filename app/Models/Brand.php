<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;

class Brand extends Model
{
    protected $fillable = ['name', 'is_active'];

    /** Selalu ikut dimuat agar form bisa menyaring merek per kategori tanpa query berulang. */
    protected $with = ['categories:id'];

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'brand_category');
    }

    /**
     * Merek hanya boleh dipakai untuk kategori yang dipetakan padanya.
     * Merek yang belum dipetakan ke kategori mana pun tidak muncul di daftar (admin perlu memetakannya).
     */
    public static function allowedForCategory(mixed $brandId, mixed $categoryId): bool
    {
        if ($categoryId === null || $categoryId === '' || ! ctype_digit((string) $categoryId) || ! ctype_digit((string) $brandId)) {
            return false;
        }

        return static::whereKey($brandId)->whereHas('categories', fn ($q) => $q->whereKey($categoryId))->exists();
    }

    /**
     * Ubah pilihan form menjadi brand_id.
     * - angka  : merek dari daftar
     * - 'other': pelanggan mengetik merek sendiri -> dipakai merek yang sudah ada (nama sama),
     *            atau dibuat baru berstatus NONAKTIF dan langsung dipetakan ke kategori yang dipilih.
     */
    public static function resolveId(mixed $id, ?string $other, mixed $categoryId = null): ?int
    {
        if ($id === 'other') {
            $name = trim((string) preg_replace('/\s+/', ' ', (string) $other));
            $brand = static::where('name', $name)->first();
            if (! $brand) {
                try {
                    $brand = static::create(['name' => $name, 'is_active' => false]);
                    if ($categoryId && ctype_digit((string) $categoryId)) {
                        $brand->categories()->syncWithoutDetaching([(int) $categoryId]);
                    }
                } catch (UniqueConstraintViolationException) {
                    $brand = static::where('name', $name)->firstOrFail();
                }
            }

            return $brand->id;
        }

        return ($id === null || $id === '') ? null : (int) $id;
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
