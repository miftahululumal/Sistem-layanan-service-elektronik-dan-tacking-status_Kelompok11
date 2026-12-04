@extends('layouts.app')
@section('title', 'Dashboard Pelanggan')
@section('heading', 'Dashboard Pelanggan')
@section('content')
<div class="glass p-6 md:p-8 mb-6 relative overflow-hidden fade-up">
    <div class="absolute -right-10 -top-10 w-60 h-60 rounded-full bg-gradient-brand opacity-20 blur-2xl"></div>
    <div class="relative flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-muted text-sm">Halo,</p>
            <h1 class="text-3xl font-bold">{{ $customer->name }}</h1>
            <p class="text-muted text-sm mt-1">Kode pelanggan: <b class="text-fg">{{ $customer->customer_code }}</b></p>
        </div>
        <a href="{{ route('customer.service-orders.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Ajukan Service</a>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <x-stat label="Service Aktif" :value="$activeCount" icon="wrench" tint="#6366f1" />
    <x-stat label="Selesai Diambil" :value="$doneCount" icon="check" tint="#10b981" :d="1" />
    <x-stat label="Perangkat" :value="$deviceCount" icon="laptop" tint="#22d3ee" :d="2" />
    <x-stat label="Menunggu Persetujuan" :value="$pendingEstimates" icon="clipboard" tint="#f59e0b" :d="3" hint="estimasi biaya" />
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 glass p-5 reveal">
        <div class="flex items-center justify-between mb-4"><h2 class="font-semibold">Tiket Terbaru</h2><a class="text-sm text-brand2 hover:underline" href="{{ route('customer.service-orders.index') }}">Lihat semua</a></div>
        <div class="space-y-3">
            @forelse ($orders as $o)
                <a href="{{ route('customer.tracking.show', $o) }}" class="block rounded-2xl border border-line p-4 hover:border-brand2 transition glass-hover">
                    <div class="flex flex-wrap items-center justify-between gap-2"><div><p class="font-display font-bold">{{ $o->ticket_number }}</p><p class="text-sm text-muted">{{ $o->device->full_name }} · {{ $o->serviceType->name }}</p></div><x-status-badge :status="$o->current_status" /></div>
                    <div class="progress mt-3"><span data-w="{{ $o->current_status->progress() }}"></span></div>
                </a>
            @empty
                <div class="text-center py-10 text-muted"><x-icon name="ticket" class="w-10 h-10 mx-auto mb-2 opacity-50" />Belum ada tiket. <a class="text-brand2" href="{{ route('customer.service-orders.create') }}">Ajukan service pertama Anda</a>.</div>
            @endforelse
        </div>
    </div>
    <div class="space-y-6">
        <div class="glass p-5 reveal"><div class="flex items-center justify-between mb-3"><h2 class="font-semibold">Perangkat Saya</h2><a class="text-sm text-brand2" href="{{ route('customer.devices.create') }}">+ Tambah</a></div>
            @forelse ($devices as $d)<div class="flex items-center gap-3 py-2 border-b border-line last:border-0"><span class="w-9 h-9 rounded-xl bg-surface2 grid place-items-center text-brand2"><x-icon name="laptop" class="w-4 h-4" /></span><div class="min-w-0"><p class="text-sm font-medium truncate">{{ $d->full_name }}</p><p class="text-xs text-muted">{{ $d->category->name }}</p></div></div>
            @empty<p class="text-sm text-muted">Belum ada perangkat.</p>@endforelse
        </div>
        <div class="glass p-5 reveal"><h2 class="font-semibold mb-3">Notifikasi</h2>
            @forelse ($notifications as $n)<form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button class="text-left w-full py-2 border-b border-line last:border-0"><p class="text-sm font-medium flex items-center gap-2">@if (! $n->read_at)<span class="w-2 h-2 rounded-full bg-brand2"></span>@endif{{ $n->title }}</p><p class="text-xs text-muted">{{ $n->message }}</p></button></form>
            @empty<p class="text-sm text-muted">Tidak ada notifikasi.</p>@endforelse
        </div>
    </div>
</div>
@endsection
