<?php

namespace App\Enums;

/** RBAC: role + daftar permission per role. Satu akun = satu role. */
enum Role: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case Technician = 'technician';
    case Owner = 'owner';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Pelanggan',
            self::Admin => 'Admin',
            self::Technician => 'Teknisi',
            self::Owner => 'Owner',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::Customer => 'customer.dashboard',
            self::Admin => 'admin.dashboard',
            self::Technician => 'technician.dashboard',
            self::Owner => 'owner.dashboard',
        };
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return match ($this) {
            self::Customer => [
                'profile.manage', 'device.manage-own', 'order.create-online', 'order.view-own',
                'estimate.respond', 'payment.view-own', 'review.create', 'notification.view',
            ],
            self::Admin => [
                'profile.manage', 'dashboard.admin', 'customer.manage', 'technician.manage', 'master.manage',
                'order.view-all', 'order.manage', 'order.create-offline', 'assignment.manage', 'estimate.propose',
                'payment.manage', 'payment.view-all', 'report.operational', 'review.view-all', 'notification.view',
            ],
            self::Technician => [
                'profile.manage', 'task.view-own', 'diagnostic.manage', 'estimate.propose',
                'progress.update', 'image.upload', 'report.own', 'notification.view',
            ],
            self::Owner => [
                'profile.manage', 'dashboard.owner', 'order.view-all', 'payment.view-all',
                'review.view-all', 'report.all', 'master.view', 'notification.view',
            ],
        };
    }

    /** @return list<string> */
    public static function allPermissions(): array
    {
        return array_values(array_unique(array_merge(...array_map(fn (self $r) => $r->permissions(), self::cases()))));
    }
}
