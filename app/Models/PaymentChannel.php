<?php

namespace App\Models;

use App\Enums\PaymentChannelType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentChannel extends Model
{
    protected $fillable = ['type', 'name', 'account_name', 'account_number', 'qr_path', 'qris_payload', 'instructions', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['type' => PaymentChannelType::class, 'is_active' => 'boolean'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
