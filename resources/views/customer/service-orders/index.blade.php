@extends('layouts.app')
@section('title', 'Tiket Saya')
@section('heading', 'Tiket Saya')
@section('content')
<x-page-head title="Tiket Saya" sub="Semua pengajuan service Anda."><a href="{{ route('customer.service-orders.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Ajukan Service</a></x-page-head>
<div class="space-y-3">
    @forelse ($orders as $o)
        <a href="{{ route('customer.tracking.show', $o) }}" class="glass p-5 block glass-hover reveal">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><p class="font-display font-bold text-lg">{{ $o->ticket_number }}</p><p class="text-sm text-muted">{{ $o->device->full_name }} · {{ $o->serviceType->name }} · {{ $o->created_at->translatedFormat('d M Y') }}</p></div>
                <x-status-badge :status="$o->current_status" />
            </div>
            <div class="progress mt-3"><span data-w="{{ $o->current_status->progress() }}"></span></div>
        </a>
    @empty
        <div class="glass p-12 text-center text-muted"><x-icon name="ticket" class="w-12 h-12 mx-auto mb-3 opacity-50" />Belum ada tiket.</div>
    @endforelse
</div>
{{ $orders->links() }}
@endsection
