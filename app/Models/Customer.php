<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['customer_code', 'name', 'phone', 'email', 'address'];   // user_id diset eksplisit

    protected static function booted(): void
    {
        static::saving(function (self $m) {
            if ($m->isDirty('phone')) {
                $m->phone_normalized = \App\Support\Phone::normalize($m->phone);
            }
        });
    }
    
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)
            ->orWhere('customer_code', 'like', $like)->orWhere('email', 'like', $like));
    }
}
