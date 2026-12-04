@extends('layouts.app')
@section('title', 'Teknisi')
@section('heading', 'Teknisi')
@section('content')
<x-page-head :title="$technician->exists ? 'Ubah Teknisi' : 'Tambah Teknisi'" />
<form method="POST" action="{{ $technician->exists ? route('admin.technicians.update', $technician) : route('admin.technicians.store') }}" class="glass p-6 max-w-2xl space-y-4">
    @csrf @if ($technician->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <x-field label="Nama" name="name" :value="$technician->user?->name" required />
        <x-field label="Email login" name="email" type="email" :value="$technician->user?->email" required />
        <x-field :label="$technician->exists ? 'Password baru (kosongkan jika tidak diubah)' : 'Password awal'" name="password" type="password" :required="! $technician->exists" autocomplete="new-password" />
        <x-field label="Telepon" name="phone" :value="$technician->phone" required />
        <x-field label="Spesialisasi" name="specialization" :value="$technician->specialization" />
        @if ($technician->exists)
            <x-field label="Ketersediaan" name="availability" type="select"><option value="available" @selected(old('availability', $technician->availability) === 'available')>Tersedia</option><option value="busy" @selected(old('availability', $technician->availability) === 'busy')>Sibuk</option><option value="off" @selected(old('availability', $technician->availability) === 'off')>Libur</option></x-field>
            <x-field label="Status akun" name="is_active" type="select"><option value="1" @selected(old('is_active', $technician->user->is_active ? '1' : '0') == '1')>Aktif</option><option value="0" @selected(old('is_active', $technician->user->is_active ? '1' : '0') == '0')>Nonaktif</option></x-field>
        @endif
    </div>
    <div class="flex gap-3"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn" href="{{ route('admin.technicians.index') }}">Kembali</a></div>
</form>
@endsection
