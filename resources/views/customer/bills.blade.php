@extends('layouts.app')
@section('title', 'Tagihan')
@section('heading', 'Tagihan')
@section('content')
<x-page-head title="Tagihan" sub="Service yang biaya finalnya sudah ditentukan dan belum lunas." />
<div class="grid md:grid-cols-2 gap-5">
    @forelse ($bills as $o)
        @php $paid = $o->totalPaid(); @endphp
        <div class="glass p-5 reveal glass-hover">
            <div class="flex items-start justify-between gap-3">
                <div><p class="font-display font-bold text-lg">{{ $o->ticket_number }}</p><p class="text-sm text-muted">{{ $o->device->full_name }} · {{ $o->serviceType->name }}</p></div>
                <x-status-badge :status="$o->current_status" />
            </div>
            <div class="grid grid-cols-2 gap-3 text-center mt-4">
                <div><p class="text-xs text-muted">Biaya Final</p><p class="font-bold">@rp($o->final_cost)</p></div>
                <div><p class="text-xs text-muted">Diterima</p><p class="font-bold text-emerald-400">@rp($paid)</p></div>
            </div>
            @if ($o->pending_count > 0)<p class="text-xs mt-3 text-amber-400">{{ $o->pending_count }} pembayaran sedang menunggu verifikasi admin.</p>@endif
            <a class="btn btn-primary w-full mt-4" href="{{ route('customer.bills.show', $o) }}"><x-icon name="wallet" class="w-4 h-4" />Bayar Sekarang</a>
        </div>
    @empty
        <div class="glass p-12 text-center text-muted md:col-span-2"><x-icon name="check" class="w-12 h-12 mx-auto mb-3 text-emerald-400" />Tidak ada tagihan. Semua pembayaran Anda sudah beres.</div>
    @endforelse
</div>
@endsection
