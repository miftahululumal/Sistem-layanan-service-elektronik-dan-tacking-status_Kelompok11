<?php

namespace App\Services;

use App\Models\ServiceOrder;
use Illuminate\Support\Carbon;

class TicketNumberService
{
    /**
     * Format SRV-YYYYMMDD-001. Wajib dipanggil di dalam DB::transaction().
     * Aman terhadap konkurensi: baris tiket hari itu dikunci (lockForUpdate) + UNIQUE index
     * sebagai pengaman terakhir (pemanggil melakukan retry bila terjadi benturan).
     */
    public function generate(?Carbon $date = null): string
    {
        $prefix = 'SRV-'.($date ?? now())->format('Ymd').'-';

        $last = ServiceOrder::where('ticket_number', 'like', $prefix.'%')
            ->orderByRaw('LENGTH(ticket_number) DESC')
            ->orderByDesc('ticket_number')
            ->lockForUpdate()
            ->value('ticket_number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
