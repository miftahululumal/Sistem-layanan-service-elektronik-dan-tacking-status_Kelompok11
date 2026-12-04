<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceOrder extends Model
{
    // Kolom sensitif (status, biaya, kepemilikan) hanya diisi lewat ServiceOrderService
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'current_status' => ServiceStatus::class,
            'final_cost' => 'decimal:2',
            'received_at' => 'datetime',
            'completed_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    /** Route key = nomor tiket (tidak berurutan/mudah ditebak seperti ID) -> mempersulit IDOR. */
    public function getRouteKeyName(): string
    {
        return 'ticket_number';
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ServiceAssignment::class)->latest('assigned_at');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(ServiceAssignment::class)->where('assignment_status', 'active')->latestOfMany('assigned_at');
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(ServiceDiagnostic::class)->latest('diagnosed_at');
    }

    public function estimates(): HasMany
    {
        return $this->hasMany(ServiceEstimate::class)->latest('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ServiceStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class)->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function latestEstimate(): ?ServiceEstimate
    {
        return $this->estimates->first() ?? $this->estimates()->first();
    }

    /** Total pembayaran berstatus PAID saja. */
    public function totalPaid(): string
    {
        return (string) $this->payments()->where('payment_status', PaymentStatus::Paid->value)->sum('amount');
    }

    public function balance(): string
    {
        return bcsub((string) ($this->final_cost ?? '0'), $this->totalPaid(), 2);
    }

    public function isPaidOff(): bool
    {
        return $this->final_cost !== null && bccomp($this->totalPaid(), (string) $this->final_cost, 2) >= 0;
    }

    public function scopeSearch($q, ?string $term)
    {
        if (! $term) {
            return $q;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $q->where(fn ($w) => $w->where('ticket_number', 'like', $like)
            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)->orWhere('phone', 'like', $like))
            ->orWhereHas('device', fn ($d) => $d->where('model', 'like', $like)));
    }
}
