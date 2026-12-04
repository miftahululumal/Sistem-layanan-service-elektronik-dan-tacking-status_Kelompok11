@extends('layouts.app')
@section('title', 'Nota '.$order->ticket_number)
@section('heading', 'Nota')
@section('content')
<div class="max-w-2xl mx-auto">
    <div class="flex justify-end gap-2 mb-4 no-print"><a class="btn" href="{{ route('admin.service-orders.show', $order) }}">Kembali</a><button class="btn btn-primary" onclick="window.print()" type="button">Cetak</button></div>
    <div class="glass p-8">
        <div class="flex justify-between items-start"><div><h1 class="text-2xl font-bold">{{ config('app.name') }}</h1><p class="text-sm text-muted">Nota Service</p></div><div class="text-right"><p class="font-display font-bold">{{ $order->ticket_number }}</p><p class="text-xs text-muted">{{ now()->translatedFormat('d M Y H:i') }}</p></div></div>
        <div class="divider"></div>
        <dl class="kv"><dt>Pelanggan</dt><dd>{{ $order->customer->name }} ({{ $order->customer->phone }})</dd><dt>Perangkat</dt><dd>{{ $order->device->full_name }}</dd><dt>Layanan</dt><dd>{{ $order->serviceType->name }}</dd><dt>Status</dt><dd>{{ $order->current_status->label() }}</dd></dl>
        <div class="divider"></div>
        <table class="tbl"><thead><tr><th>Kode</th><th>Metode</th><th>Tanggal</th><th class="text-right">Jumlah</th></tr></thead><tbody>
            @forelse ($order->payments as $p)<tr><td>{{ $p->payment_code }}</td><td>{{ $p->payment_method->label() }}</td><td>{{ $p->paid_at?->translatedFormat('d M Y') }}</td><td class="text-right">@rp($p->amount)</td></tr>@empty<tr><td colspan="4" class="text-muted text-center">Belum ada pembayaran.</td></tr>@endforelse
        </tbody></table>
        <div class="divider"></div>
        <dl class="kv"><dt>Biaya final</dt><dd>@rp($pay['final'])</dd><dt>Total dibayar</dt><dd>@rp($pay['paid'])</dd><dt>Sisa tagihan</dt><dd class="font-bold">@rp($pay['balance']) {{ $pay['is_paid_off'] ? '(LUNAS)' : '' }}</dd></dl>
    </div>
</div>
@endsection
