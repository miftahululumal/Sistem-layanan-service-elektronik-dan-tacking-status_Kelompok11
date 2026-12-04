<?php

namespace App\Models\Concerns;

use LogicException;

/** Record hanya boleh ditambah: tidak boleh diubah/dihapus (riwayat status, dsb). */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(function () {
            throw new LogicException('Riwayat bersifat append-only dan tidak dapat diubah.');
        });
        static::deleting(function () {
            throw new LogicException('Riwayat bersifat append-only dan tidak dapat dihapus.');
        });
    }
}
