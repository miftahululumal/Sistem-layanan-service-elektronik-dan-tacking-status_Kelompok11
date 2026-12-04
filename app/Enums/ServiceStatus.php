<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Rejected = 'rejected';
    case Accepted = 'accepted';
    case WaitingInspection = 'waiting_inspection';
    case Inspecting = 'inspecting';
    case WaitingApproval = 'waiting_approval';
    case WaitingSparepart = 'waiting_sparepart';
    case Repairing = 'repairing';
    case Testing = 'testing';
    case Completed = 'completed';
    case ReadyForPickup = 'ready_for_pickup';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'Menunggu Konfirmasi',
            self::Rejected => 'Ditolak',
            self::Accepted => 'Diterima',
            self::WaitingInspection => 'Menunggu Pemeriksaan',
            self::Inspecting => 'Sedang Diperiksa',
            self::WaitingApproval => 'Menunggu Persetujuan',
            self::WaitingSparepart => 'Menunggu Sparepart',
            self::Repairing => 'Sedang Diperbaiki',
            self::Testing => 'Pengujian',
            self::Completed => 'Selesai Dikerjakan',
            self::ReadyForPickup => 'Siap Diambil',
            self::PickedUp => 'Sudah Diambil',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** Warna badge (kelas CSS .badge-{color}) */
    public function color(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'amber',
            self::Rejected, self::Cancelled => 'rose',
            self::Accepted, self::WaitingInspection => 'sky',
            self::Inspecting, self::Testing => 'violet',
            self::WaitingApproval, self::WaitingSparepart => 'orange',
            self::Repairing => 'blue',
            self::Completed, self::ReadyForPickup, self::PickedUp => 'emerald',
        };
    }

    /** Urutan alur normal, dipakai untuk progress bar tracking (0-100). */
    public function progress(): int
    {
        return match ($this) {
            self::PendingConfirmation => 8,
            self::Accepted => 18,
            self::WaitingInspection => 28,
            self::Inspecting => 40,
            self::WaitingApproval => 52,
            self::WaitingSparepart => 62,
            self::Repairing => 72,
            self::Testing => 82,
            self::Completed => 90,
            self::ReadyForPickup => 96,
            self::PickedUp => 100,
            self::Rejected, self::Cancelled => 100,
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Rejected, self::Cancelled, self::PickedUp], true);
    }

    /** Aturan transisi (state machine). Status akhir tidak punya transisi lanjutan. */
    public function allowedNext(): array
    {
        return match ($this) {
            self::PendingConfirmation => [self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted => [self::WaitingInspection, self::Cancelled],
            self::WaitingInspection => [self::Inspecting, self::Cancelled],
            self::Inspecting => [self::WaitingApproval, self::Cancelled],
            self::WaitingApproval => [self::Repairing, self::Inspecting, self::Cancelled],
            self::WaitingSparepart => [self::Repairing, self::WaitingApproval, self::Cancelled],
            self::Repairing => [self::WaitingSparepart, self::WaitingApproval, self::Testing, self::Cancelled],
            self::Testing => [self::Repairing, self::Completed],
            self::Completed => [self::ReadyForPickup],
            self::ReadyForPickup => [self::PickedUp],
            self::Rejected, self::Cancelled, self::PickedUp => [],
        };
    }

    /** Role yang berwenang menetapkan status TUJUAN ini secara manual. */
    public function settableBy(): array
    {
        return match ($this) {
            self::Accepted, self::Rejected, self::WaitingInspection, self::ReadyForPickup,
            self::PickedUp, self::Cancelled => [Role::Admin],
            self::WaitingApproval, self::WaitingSparepart => [Role::Admin, Role::Technician],
            self::Inspecting, self::Repairing, self::Testing, self::Completed => [Role::Technician],
            self::PendingConfirmation => [],
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
