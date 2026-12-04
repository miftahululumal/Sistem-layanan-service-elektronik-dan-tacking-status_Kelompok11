@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('content')
<x-page-head title="Dashboard Operasional" :sub="now()->translatedFormat('l, d F Y')"><a href="{{ route('admin.service-orders.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Catat Service Offline</a></x-page-head>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <x-stat label="Menunggu Konfirmasi" :value="$cards['pending']" icon="clock" tint="#f59e0b" hint="pengajuan online" />
    <x-stat label="Diperiksa / Antri" :value="$cards['waiting']" icon="search" tint="#6366f1" :d="1" />
    <x-stat label="Dikerjakan" :value="$cards['working']" icon="wrench" tint="#22d3ee" :d="2" />
    <x-stat label="Siap Diambil" :value="$cards['ready']" icon="package" tint="#10b981" :d="3" />
</div>
<div class="grid sm:grid-cols-3 gap-4 mb-6">
    <x-stat label="Order Hari Ini" :value="$cards['today']" icon="ticket" tint="#e879f9" />
    <x-stat label="Pemasukan Hari Ini" :value="$cards['revenue_today']" prefix="Rp " icon="wallet" tint="#10b981" :d="1" />
    <x-stat label="Pemasukan Bulan Ini" :value="$cards['revenue_month']" prefix="Rp " icon="trending" tint="#6366f1" :d="2" />
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="glass p-5 lg:col-span-2 reveal"><h2 class="font-semibold">Order 7 Hari Terakhir</h2><x-chart-bars :data="$days" /></div>
    <div class="glass p-5 reveal">
        <h2 class="font-semibold mb-3 flex items-center gap-2"><x-icon name="alert" class="w-5 h-5 text-amber-400" />Perlu Konfirmasi</h2>
        @forelse ($attention as $o)
            <a href="{{ route('admin.service-orders.show', $o) }}" class="block rounded-xl border border-line p-3 mb-2 hover:border-amber-400 transition"><p class="font-semibold text-sm">{{ $o->ticket_number }}</p><p class="text-xs text-muted">{{ $o->customer->name }} · {{ $o->device->full_name }}</p></a>
        @empty
            <p class="text-sm text-muted">Tidak ada pengajuan menunggu 🎉</p>
        @endforelse
    </div>
</div>

<div class="glass p-5 reveal">
    <div class="flex items-center justify-between mb-3"><h2 class="font-semibold">Order Terbaru</h2><a class="text-sm text-brand2" href="{{ route('admin.service-orders.index') }}">Semua order</a></div>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Tiket</th><th>Pelanggan</th><th>Perangkat</th><th>Layanan</th><th>Status</th></tr></thead>
        <tbody>@foreach ($recent as $o)<tr><td><a class="font-semibold text-brand2" href="{{ route('admin.service-orders.show', $o) }}">{{ $o->ticket_number }}</a></td><td>{{ $o->customer->name }}</td><td>{{ $o->device->full_name }}</td><td>{{ $o->serviceType->name }}</td><td><x-status-badge :status="$o->current_status" /></td></tr>@endforeach</tbody>
    </table></div>
</div>
@endsection
