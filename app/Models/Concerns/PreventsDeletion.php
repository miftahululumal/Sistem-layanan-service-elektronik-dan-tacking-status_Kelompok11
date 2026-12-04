<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Data transaksi/audit tidak boleh dihapus (soft/hard). Dipasang pada Payment, Diagnostic, Estimate, dll.
 */
trait PreventsDeletion
{
    public static function bootPreventsDeletion(): void
    {
        static::deleting(function () {
            throw new LogicException('Data transaksi/audit tidak boleh dihapus.');
        });
    }
}
