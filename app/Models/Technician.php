<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Technician extends Model
{
    protected $fillable = ['technician_code', 'specialization', 'phone', 'availability'];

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

    public function assignments(): HasMany
    {
        return $this->hasMany(ServiceAssignment::class);
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(ServiceDiagnostic::class);
    }
}
