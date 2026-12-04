@extends('layouts.app')
@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')
@section('content')
<x-page-head title="Catatan Pembayaran" sub="Pembayaran bersifat append-only (tidak dapat dihapus)."><div class="glass px-4 py-2 text-sm">Total diterima: <b class="text-emerald-400">@rp($total)</b></div></x-page-head>
<form method="GET" class="glass p-3 mb-4 flex flex-wrap gap-2"><input class="input flex-1 min-w-[200px]" name="q" value="{{ request('q') }}" placeholder="Kode pembayaran / tiket"><select class="input !w-auto" name="status"><option value="">Semua</option>@foreach (\App\Enums\PaymentStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select><button class="btn" type="submit"><x-icon name="search" class="w-4 h-4" /></button></form>
<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr><th>Kode</th><th>Tiket</th><th>Pelanggan</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
    <tbody>
    @forelse ($payments as $p)
        <tr><td class="font-semibold">{{ $p->payment_code }}</td><td><a class="text-brand2" href="{{ route('admin.service-orders.show', $p->serviceOrder) }}">{{ $p->serviceOrder->ticket_number }}</a></td><td>{{ $p->serviceOrder->customer->name }}</td><td>{{ $p->payment_method->label() }}</td><td>@rp($p->amount)</td>
            <td><span class="badge badge-{{ ['paid' => 'emerald', 'pending' => 'amber', 'failed' => 'rose'][$p->payment_status->value] }}">{{ $p->payment_status->label() }}</span></td><td class="text-muted">{{ ($p->paid_at ?? $p->created_at)->translatedFormat('d M Y H:i') }}</td>
            <td class="text-right whitespace-nowrap">@if ($p->payment_status === \App\Enums\PaymentStatus::Pending)
                <form class="inline" method="POST" action="{{ route('admin.payments.resolve', $p) }}">@csrf <input type="hidden" name="to" value="paid"><button class="btn btn-sm btn-ok" type="submit">Terima</button></form>
                <form class="inline" method="POST" action="{{ route('admin.payments.resolve', $p) }}">@csrf <input type="hidden" name="to" value="failed"><button class="btn btn-sm btn-danger" type="submit">Gagal</button></form>@endif</td></tr>
    @empty<tr><td colspan="8" class="text-center text-muted py-8">Belum ada pembayaran.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $payments->links() }}
@endsection
