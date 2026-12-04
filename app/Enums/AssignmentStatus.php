<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case Active = 'active';
    case Replaced = 'replaced';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Replaced => 'Diganti',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
