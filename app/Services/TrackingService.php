<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;

class TrackingService
{
    /** Tahapan utama untuk stepper animasi pada halaman tracking. */
    public const STAGES = [
        ['Diajukan', 'ticket'],
        ['Diterima', 'check'],
        ['Diperiksa', 'search'],
        ['Persetujuan', 'clipboard'],
        ['Diperbaiki', 'wrench'],
        ['Pengujian', 'cpu'],
        ['Siap Diambil', 'package'],
        ['Selesai', 'star'],
    ];

    public function stageIndex(ServiceStatus $s): int
    {
        return match ($s) {
            ServiceStatus::PendingConfirmation => 0,
            ServiceStatus::Accepted, ServiceStatus::WaitingInspection => 1,
            ServiceStatus::Inspecting => 2,
            ServiceStatus::WaitingApproval => 3,
            ServiceStatus::WaitingSparepart, ServiceStatus::Repairing => 4,
            ServiceStatus::Testing, ServiceStatus::Completed => 5,
            ServiceStatus::ReadyForPickup => 6,
            ServiceStatus::PickedUp => 7,
            ServiceStatus::Rejected, ServiceStatus::Cancelled => -1,
        };
    }

    /** Data yang AMAN ditampilkan ke pelanggan (tanpa data internal / nama staf). */
    public function forCustomer(ServiceOrder $order): array
    {
        $order->load(['device.category', 'device.brand', 'serviceType', 'histories.updatedBy', 'diagnostics', 'estimates', 'images', 'review']);

        $timeline = $order->histories->map(fn ($h) => [
            'label' => $h->new_status->label(),
            'color' => $h->new_status->color(),
            'note' => $h->description,
            'at' => $h->created_at,
            'by' => $h->updatedBy?->role->label() ?? 'Sistem',
        ])->reverse()->values();

        return [
            'stage' => $this->stageIndex($order->current_status),
            'stages' => self::STAGES,
            'timeline' => $timeline,
            'estimates' => $order->estimates,
            'diagnostics' => $order->diagnostics,
            'payments' => $order->payments()->where('payment_status', PaymentStatus::Paid->value)->get(),
            'pending_estimate' => $order->estimates->first(fn ($e) => $e->approval_status === ApprovalStatus::Pending && $e->id === $order->estimates->first()?->id),
        ];
    }
}
