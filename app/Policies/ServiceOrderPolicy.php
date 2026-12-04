<?php

namespace App\Policies;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\ServiceEstimate;
use App\Models\ServiceOrder;
use App\Models\User;

/**
 * Otorisasi KEPEMILIKAN data (anti-IDOR). Middleware role hanya cek "siapa",
 * policy ini cek "milik siapa".
 */
class ServiceOrderPolicy
{
    public function view(User $user, ServiceOrder $order): bool
    {
        return match ($user->role) {
            Role::Admin, Role::Owner => true,
            Role::Customer => $order->customer?->user_id === $user->id,
            // teknisi: sedang ATAU pernah ditugaskan
            Role::Technician => $user->technician
                && $order->assignments()->where('technician_id', $user->technician->id)->exists(),
        };
    }

    public function manage(User $user, ServiceOrder $order): bool
    {
        return $user->role === Role::Admin;
    }

    /** Teknisi hanya boleh MENGUBAH pekerjaan yang sedang aktif ditugaskan kepadanya. */
    public function work(User $user, ServiceOrder $order): bool
    {
        return $user->role === Role::Technician && $user->technician
            && ! $order->current_status->isFinal()
            && $order->assignments()->where('technician_id', $user->technician->id)->where('assignment_status', 'active')->exists();
    }

    public function respondEstimate(User $user, ServiceOrder $order, ServiceEstimate $estimate): bool
    {
        return $user->role === Role::Customer
            && $order->customer?->user_id === $user->id
            && $estimate->service_order_id === $order->id
            && $estimate->approval_status === ApprovalStatus::Pending
            && $order->current_status === ServiceStatus::WaitingApproval;
    }

    public function review(User $user, ServiceOrder $order): bool
    {
        return $user->role === Role::Customer
            && $order->customer?->user_id === $user->id
            && in_array($order->current_status, [ServiceStatus::Completed, ServiceStatus::ReadyForPickup, ServiceStatus::PickedUp], true)
            && ! $order->review()->exists();
    }
}
