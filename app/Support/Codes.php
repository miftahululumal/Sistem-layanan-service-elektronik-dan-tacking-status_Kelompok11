<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Codes
{
    /** Placeholder unik sementara, lalu diganti kode berbasis ID (mis. CUS-00012). */
    public static function placeholder(): string
    {
        return 'TMP'.Str::upper(Str::random(20));
    }

    public static function assign(Model $model, string $prefix, string $column): void
    {
        $model->forceFill([$column => $prefix.str_pad((string) $model->getKey(), 5, '0', STR_PAD_LEFT)])->save();
    }

    /** Hindari CSV/Excel formula injection pada ekspor. */
    public static function csvSafe(mixed $v): string
    {
        $v = (string) $v;

        return $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }
}
