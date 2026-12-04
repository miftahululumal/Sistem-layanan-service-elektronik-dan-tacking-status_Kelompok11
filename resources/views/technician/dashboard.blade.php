@extends('layouts.app')
@section('title', 'Dashboard Teknisi')
@section('heading', 'Dashboard Teknisi')
@section('content')
<x-page-head title="Halo, {{ auth()->user()->name }}" sub="{{ $tech->technician_code }} · {{ $tech->specialization ?: 'Teknisi Umum' }}" />
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <x-stat label="Menunggu Diperiksa" :value="$cards['waiting']" icon="clock" tint="#f59e0b" />
    <x-stat label="Diperiksa / Approval" :value="$cards['inspecting']" icon="search" tint="#a78bfa" :d="1" />
    <x-stat label="Diperbaiki" :value="$cards['repairing']" icon="wrench" tint="#6366f1" :d="2" />
    <x-stat label="Pengujian" :value="$cards['testing']" icon="cpu" tint="#22d3ee" :d="3" />
    <x-stat label="Total Selesai" :value="$cards['done']" icon="check" tint="#10b981" :d="4" class="col-span-2 lg:col-span-1" />
</div>
<div class="glass p-5 reveal">
    <div class="flex items-center justify-between mb-3"><h2 class="font-semibold">Tugas Aktif Saya</h2><a class="text-sm text-brand2" href="{{ route('technician.tasks.index') }}">Semua tugas</a></div>
    <div class="grid md:grid-cols-2 gap-3">
        @forelse ($tasks as $o)
            <a href="{{ route('technician.tasks.show', $o) }}" class="rounded-2xl border border-line p-4 glass-hover block">
                <div class="flex justify-between gap-2"><p class="font-display font-bold">{{ $o->ticket_number }}</p><x-status-badge :status="$o->current_status" /></div>
                <p class="text-sm text-muted mt-1">{{ $o->device->full_name }} · {{ $o->serviceType->name }}</p>
                <div class="progress mt-3"><span data-w="{{ $o->current_status->progress() }}"></span></div>
            </a>
        @empty<p class="text-muted text-sm col-span-full py-6 text-center">Belum ada tugas aktif.</p>@endforelse
    </div>
</div>
@endsection
