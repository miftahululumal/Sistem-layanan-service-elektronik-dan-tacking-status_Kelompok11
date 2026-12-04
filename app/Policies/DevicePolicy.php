<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function view(User $user, Device $device): bool
    {
        return match ($user->role) {
            Role::Admin, Role::Owner => true,
            Role::Customer => $device->customer?->user_id === $user->id,
            Role::Technician => $user->technician && $device->serviceOrders()
                ->whereHas('assignments', fn ($a) => $a->where('technician_id', $user->technician->id))->exists(),
        };
    }

    public function update(User $user, Device $device): bool
    {
        return $user->role === Role::Admin
            || ($user->role === Role::Customer && $device->customer?->user_id === $user->id);
    }

    public function delete(User $user, Device $device): bool
    {
        return $this->update($user, $device) && ! $device->serviceOrders()->exists();
    }
}
