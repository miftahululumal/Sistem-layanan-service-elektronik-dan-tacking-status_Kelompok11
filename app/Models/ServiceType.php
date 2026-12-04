<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;

class ServiceType extends Model
{
    protected $fillable = ['name', 'description', 'base_price', 'is_active'];

    /**
     * Ubah pilihan form menjadi service_type_id.
     * - angka  : jenis layanan dari daftar
     * - 'other': pelanggan menulis jenis layanan/kerusakan sendiri -> dipakai yang sudah ada (nama sama),
     *            atau dibuat baru berstatus NONAKTIF (tidak muncul di daftar pelanggan lain; admin bisa mengaktifkannya).
     */
    public static function resolveId(mixed $id, ?string $other): int
    {
        if ($id === 'other') {
            $name = trim((string) preg_replace('/\s+/', ' ', (string) $other));
            $type = static::where('name', $name)->first();
            if (! $type) {
                try {
                    $type = static::create(['name' => $name, 'description' => 'Ditambahkan pelanggan (pilihan Lainnya)', 'base_price' => 0, 'is_active' => false]);
                } catch (UniqueConstraintViolationException) {
                    $type = static::where('name', $name)->firstOrFail();
                }
            }

            return $type->id;
        }

        return (int) $id;
    }

    protected function casts(): array
    {
        return ['base_price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
