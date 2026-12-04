<?php

namespace App\Models;

use App\Enums\ServiceStatus;
use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceStatusHistory extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;      // append-only, tanpa updated_at

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'old_status' => ServiceStatus::class,
            'new_status' => ServiceStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
