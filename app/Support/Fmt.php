<?php

namespace App\Support;

class Fmt
{
    public static function rp(mixed $v): string
    {
        return 'Rp '.number_format((float) $v, 0, ',', '.');
    }
}
