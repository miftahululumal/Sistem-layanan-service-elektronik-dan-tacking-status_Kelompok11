<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Models\Concerns\PreventsDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceEstimate extends Model
{
    use PreventsDeletion;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'labor_cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'total_estimate' => 'decimal:2',
            'approval_status' => ApprovalStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function diagnostic(): BelongsTo
    {
        return $this->belongsTo(ServiceDiagnostic::class, 'diagnostic_id');
    }
}
