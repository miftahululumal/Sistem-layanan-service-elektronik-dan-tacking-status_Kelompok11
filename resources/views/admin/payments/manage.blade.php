@extends('layouts.app')
@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')
@push('head')<link rel="stylesheet" href="{{ asset('pay-manual.css') }}?v={{ @filemtime(public_path('pay-manual.css')) }}">@endpush
@section('content')
<x-page-head title="Verifikasi Pembayaran" sub="Periksa bukti pelanggan, cocokkan dengan mutasi rekening / e-wallet, lalu terima atau tolak.">
    <a class="btn btn-sm" href="{{ route('admin.payment-channels.index') }}"><x-icon name="card" class="w-4 h-4" />Atur Metode Bayar</a>
    <div class="glass px-4 py-2 text-sm">Total diterima: <b class="text-emerald-400">@rp($total)</b></div>
</x-page-head>

@if ($pendingCount > 0)
    <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="glass p-4 mb-4 flex items-center gap-3 glass-hover" style="border-color:rgba(251,191,36,.45)">
        <span class="pm-wait"><i></i> {{ $pendingCount }}</span>
        <span class="font-semibold">{{ $pendingCount }} pembayaran menunggu verifikasi Anda</span>
        <x-icon name="arrow-right" class="w-4 h-4 ml-auto" />
    </a>
@endif

<form method="GET" class="glass p-3 mb-4 flex flex-wrap gap-2">
    <input class="input flex-1 min-w-[200px]" name="q" value="{{ request('q') }}" placeholder="Kode pembayaran / nama pengirim / tiket">
    <select class="input !w-auto" name="status"><option value="">Semua status</option>@foreach (\App\Enums\PaymentStatus::cases() as $s)<option value="{{ $s->value }}" @selected($active === $s->value)>{{ $s->label() }}</option>@endforeach</select>
    <button class="btn" type="submit"><x-icon name="search" class="w-4 h-4" /></button>
</form>

<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr><th>Bukti</th><th>Kode</th><th>Tiket / Pelanggan</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Waktu</th><th></th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr>
            <td>@if ($p->hasProof())<a href="{{ route('admin.payments.show', $p) }}"><img class="pm-thumb" loading="lazy" src="{{ route('files.payment-proof', $p->id) }}" alt="Bukti {{ $p->payment_code }}"></a>@else<span class="text-muted">-</span>@endif</td>
            <td class="font-semibold">{{ $p->payment_code }}</td>
            <td><a class="text-brand2 font-semibold" href="{{ route('admin.service-orders.show', $p->serviceOrder) }}">{{ $p->serviceOrder->ticket_number }}</a><p class="text-xs text-muted">{{ $p->serviceOrder->customer->name }}</p></td>
            <td>{{ $p->channel?->name ?? $p->payment_method->label() }}<p class="text-xs text-muted">{{ $p->sender_name ? 'a.n. '.$p->sender_name : ($p->hasProof() ? '' : 'konfirmasi pelanggan') }}</p></td>
            <td>@rp($p->amount)</td>
            <td><span class="badge badge-{{ $p->payment_status->color() }}">{{ $p->payment_status->label() }}</span></td>
            <td class="text-muted whitespace-nowrap">{{ ($p->paid_at ?? $p->created_at)->translatedFormat('d M Y H:i') }}</td>
            <td class="text-right"><a class="btn btn-sm {{ $p->payment_status === \App\Enums\PaymentStatus::Pending ? 'btn-primary' : '' }}" href="{{ route('admin.payments.show', $p) }}">{{ $p->payment_status === \App\Enums\PaymentStatus::Pending ? 'Periksa' : 'Detail' }}</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-8">Belum ada pembayaran.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $payments->links() }}
@endsection
