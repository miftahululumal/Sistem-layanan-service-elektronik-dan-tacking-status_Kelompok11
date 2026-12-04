@extends('layouts.app')
@section('title', 'Pelanggan')
@section('heading', 'Pelanggan')
@section('content')
<x-page-head title="Data Pelanggan" sub="Pelanggan online (punya akun) dan offline (tanpa akun)."><a href="{{ route('admin.customers.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Pelanggan Offline</a></x-page-head>
<form class="glass p-3 mb-4 flex gap-2" method="GET"><input class="input" name="q" value="{{ request('q') }}" placeholder="Cari nama, telepon, kode, email..."><button class="btn" type="submit"><x-icon name="search" class="w-4 h-4" /></button></form>
<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr><th>Kode</th><th>Nama</th><th>Telepon</th><th>Akun</th><th>Order</th><th></th></tr></thead>
    <tbody>
    @forelse ($customers as $c)
        <tr><td class="font-semibold">{{ $c->customer_code }}</td><td>{{ $c->name }}</td><td>{{ $c->phone }}</td>
            <td>@if ($c->user)<span class="badge badge-emerald">{{ $c->user->email }}</span>@else<span class="badge badge-slate">Tanpa akun</span>@endif</td>
            <td>{{ $c->service_orders_count }}</td><td class="text-right"><a class="btn btn-sm" href="{{ route('admin.customers.edit', $c) }}"><x-icon name="edit" class="w-3.5 h-3.5" />Detail</a></td></tr>
    @empty<tr><td colspan="6" class="text-center text-muted py-8">Tidak ada data.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $customers->links() }}
@endsection
