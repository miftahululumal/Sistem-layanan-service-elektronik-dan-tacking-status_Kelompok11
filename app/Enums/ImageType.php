<?php

namespace App\Enums;

enum ImageType: string
{
    case Before = 'before';
    case Diagnosis = 'diagnosis';
    case Progress = 'progress';
    case After = 'after';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'Sebelum',
            self::Diagnosis => 'Diagnosis',
            self::Progress => 'Progres',
            self::After => 'Sesudah',
            self::Other => 'Lainnya',
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
