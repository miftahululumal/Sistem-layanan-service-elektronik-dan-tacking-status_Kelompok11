@extends('layouts.app')
@section('title', 'Pelanggan')
@section('heading', 'Pelanggan')
@section('content')
<x-page-head :title="$customer->exists ? 'Ubah Pelanggan '.$customer->customer_code : 'Pelanggan Offline Baru'" />
<div class="grid lg:grid-cols-2 gap-6">
    <form method="POST" action="{{ $customer->exists ? route('admin.customers.update', $customer) : route('admin.customers.store') }}" class="glass p-6 space-y-4">
        @csrf @if ($customer->exists) @method('PUT') @endif
        <x-field label="Nama" name="name" :value="$customer->name" required />
        <x-field label="Telepon" name="phone" :value="$customer->phone" required />
        <x-field label="Email" name="email" type="email" :value="$customer->email" />
        <x-field label="Alamat" name="address" type="textarea" :value="$customer->address" />
        <div class="flex gap-3"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn" href="{{ route('admin.customers.index') }}">Kembali</a></div>
    </form>
    @if ($customer->exists)
    <div class="glass p-6 h-fit space-y-3">
        <h3 class="font-semibold flex items-center gap-2"><x-icon name="link" class="w-5 h-5 text-brand2" />Akun Tracking Online</h3>
        @if ($customer->user)
            <p class="text-sm">Terhubung ke akun <b>{{ $customer->user->email }}</b>.</p>
        @else
            <p class="text-sm text-muted">Profil ini belum punya akun. Setelah <b>identitas diverifikasi</b>, hubungkan ke akun pelanggan agar bisa tracking online.</p>
            <form method="POST" action="{{ route('admin.customers.link-user', $customer) }}" class="space-y-3" data-confirm="Pastikan identitas pelanggan sudah diverifikasi. Lanjutkan?">
                @csrf
                <x-field label="Email akun pelanggan" name="email" type="email" required />
                <button class="btn btn-primary" type="submit">Hubungkan</button>
            </form>
        @endif
    </div>
    @endif
</div>
@endsection
