<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai',
            self::Transfer => 'Transfer',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
