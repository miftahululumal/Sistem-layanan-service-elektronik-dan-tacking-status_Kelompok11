@extends('layouts.app')
@section('title', 'Order Service')
@section('heading', 'Order Service')
@section('content')
@php $sortLink = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'dir' => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc']); @endphp
<x-page-head title="Order Service" sub="Online & offline"><a href="{{ route('admin.service-orders.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Catat Offline</a></x-page-head>
<form method="GET" class="glass p-3 mb-4 grid sm:grid-cols-4 gap-2">
    <input class="input sm:col-span-2" name="q" value="{{ request('q') }}" placeholder="Cari tiket, nama, telepon, perangkat...">
    <select class="input" name="status"><option value="">Semua status</option>@foreach (\App\Enums\ServiceStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select>
    <div class="flex gap-2"><select class="input" name="channel"><option value="">Semua channel</option><option value="online" @selected(request('channel') === 'online')>Online</option><option value="offline" @selected(request('channel') === 'offline')>Offline</option></select><button class="btn" type="submit"><x-icon name="search" class="w-4 h-4" /></button></div>
</form>
<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr><th><a class="sort" href="{{ $sortLink('ticket_number') }}">Tiket ⇅</a></th><th>Pelanggan</th><th>Perangkat</th><th><a class="sort" href="{{ $sortLink('channel') }}">Channel ⇅</a></th><th>Teknisi</th><th><a class="sort" href="{{ $sortLink('current_status') }}">Status ⇅</a></th><th><a class="sort" href="{{ $sortLink('created_at') }}">Dibuat ⇅</a></th></tr></thead>
    <tbody>
    @forelse ($orders as $o)
        <tr><td><a class="font-semibold text-brand2" href="{{ route('admin.service-orders.show', $o) }}">{{ $o->ticket_number }}</a></td><td>{{ $o->customer->name }}</td><td>{{ $o->device->full_name }}</td>
            <td><span class="badge badge-{{ $o->channel->value === 'online' ? 'sky' : 'slate' }}">{{ $o->channel->label() }}</span></td>
            <td class="text-muted">{{ $o->activeAssignment?->technician?->user->name ?? '-' }}</td><td><x-status-badge :status="$o->current_status" /></td><td class="text-muted whitespace-nowrap">{{ $o->created_at->translatedFormat('d M Y') }}</td></tr>
    @empty<tr><td colspan="7" class="text-center text-muted py-8">Tidak ada order.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $orders->links() }}
@endsection
