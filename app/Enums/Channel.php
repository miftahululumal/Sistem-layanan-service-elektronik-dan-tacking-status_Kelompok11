<?php

namespace App\Enums;

enum Channel: string
{
    case Online = 'online';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Online',
            self::Offline => 'Offline',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
