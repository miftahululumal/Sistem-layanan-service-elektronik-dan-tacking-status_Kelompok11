@extends('layouts.app')
@section('title', 'Perangkat Saya')
@section('heading', 'Perangkat Saya')
@section('content')
<x-page-head title="Perangkat Saya" sub="Daftar perangkat elektronik yang pernah/akan diservice."><a href="{{ route('customer.devices.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Tambah Perangkat</a></x-page-head>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @forelse ($devices as $i => $d)
        <div class="glass p-5 reveal glass-hover tilt" style="--d: {{ $i % 3 }}">
            <div class="flex items-start justify-between"><span class="w-12 h-12 rounded-2xl bg-gradient-brand text-white grid place-items-center"><x-icon name="laptop" class="w-6 h-6" /></span><span class="badge badge-slate">{{ $d->category->name }}</span></div>
            <h3 class="font-semibold mt-4">{{ $d->full_name }}</h3>
            <p class="text-xs text-muted">S/N: {{ $d->serial_number ?: '-' }} · {{ $d->service_orders_count }}x service</p>
            <div class="flex gap-2 mt-4">
                <a href="{{ route('customer.devices.edit', $d->id) }}" class="btn btn-sm"><x-icon name="edit" class="w-3.5 h-3.5" />Ubah</a>
                @if ($d->service_orders_count === 0)
                    <form method="POST" action="{{ route('customer.devices.destroy', $d->id) }}" data-confirm="Hapus perangkat ini?">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit"><x-icon name="x" class="w-3.5 h-3.5" />Hapus</button></form>
                @endif
            </div>
        </div>
    @empty
        <div class="col-span-full glass p-12 text-center text-muted"><x-icon name="laptop" class="w-12 h-12 mx-auto mb-3 opacity-50" />Belum ada perangkat.</div>
    @endforelse
</div>
{{ $devices->links() }}
@endsection
