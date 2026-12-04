<?php

namespace App\Models;

use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceDiagnostic extends Model
{
    use PreventsDeletion;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diagnosed_at' => 'datetime'];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function estimates(): HasMany
    {
        return $this->hasMany(ServiceEstimate::class, 'diagnostic_id');
    }
}
