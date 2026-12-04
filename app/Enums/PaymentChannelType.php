<?php

namespace App\Enums;

enum PaymentChannelType: string
{
    case Bank = 'bank';
    case Ewallet = 'ewallet';
    case Qris = 'qris';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Transfer Bank',
            self::Ewallet => 'E-Wallet',
            self::Qris => 'QRIS',
            self::Cash => 'Bayar di Toko',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Bank => 'card',
            self::Ewallet => 'wallet',
            self::Qris => 'grid',
            self::Cash => 'home',
        };
    }

    /** Bayar di toko tidak perlu bukti: admin mencatat pembayaran tunai langsung. */
    public function requiresProof(): bool
    {
        return $this !== self::Cash;
    }

    public function needsAccount(): bool
    {
        return in_array($this, [self::Bank, self::Ewallet], true);
    }

    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
