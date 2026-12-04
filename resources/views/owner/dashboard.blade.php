@extends('layouts.app')
@section('title', 'Dashboard Owner')
@section('heading', 'Dashboard Owner')
@section('content')
<x-page-head title="Ringkasan Bisnis" :sub="'Bulan '.now()->translatedFormat('F Y')"><a class="btn btn-primary" href="{{ route('owner.reports.index') }}"><x-icon name="chart" class="w-4 h-4" />Laporan Lengkap</a></x-page-head>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat label="Pendapatan Bulan Ini" :value="$month['revenue']" prefix="Rp " icon="wallet" tint="#10b981" />
    <x-stat label="Order Bulan Ini" :value="$month['total']" icon="ticket" tint="#6366f1" :d="1" />
    <x-stat label="Selesai Bulan Ini" :value="$month['done']" icon="check" tint="#22d3ee" :d="2" />
    <x-stat label="Belum Lunas" :value="$unpaid" icon="alert" tint="#f59e0b" :d="3" hint="order dengan sisa tagihan" />
</div>
<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="glass p-5 lg:col-span-2 reveal"><div class="flex justify-between"><h2 class="font-semibold">Pendapatan 6 Bulan Terakhir</h2><span class="text-xs text-muted">dalam ribuan rupiah</span></div><x-chart-bars :data="$revenue6" :money="true" /></div>
    <div class="glass p-5 reveal"><h2 class="font-semibold mb-4">Kepuasan Pelanggan</h2><div class="text-center py-4"><p class="font-display text-6xl font-bold text-gradient" data-count="{{ $rating }}" data-decimals="1">0</p><div class="flex justify-center gap-1 text-amber-400 mt-2">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" class="w-5 h-5 {{ $i <= round($rating) ? '' : 'opacity-25' }}" />@endfor</div><p class="text-xs text-muted mt-2">rata-rata rating</p></div><div class="divider"></div><p class="text-sm text-muted">Total pembayaran diterima: <b class="text-fg">@rp($paidTotal)</b></p></div>
</div>
<div class="grid lg:grid-cols-2 gap-6">
    <div class="glass p-5 reveal"><h2 class="font-semibold mb-4">Distribusi Jenis Layanan</h2><x-chart-donut :data="$byType->map(fn ($r) => ['label' => $r->name, 'value' => $r->c])->values()->all()" /></div>
    <div class="glass p-5 reveal"><h2 class="font-semibold mb-4">Performa Teknisi</h2>
        @forelse ($techs as $t)<div class="mb-3"><div class="flex justify-between text-sm"><span>{{ $t->name }}</span><span class="text-muted">{{ $t->done }}/{{ $t->total }}</span></div><div class="progress mt-1"><span data-w="{{ $t->total ? round($t->done / $t->total * 100) : 0 }}"></span></div></div>@empty<p class="text-sm text-muted">Belum ada data.</p>@endforelse
    </div>
</div>
@endsection
