@extends('layouts.app')
@section('title', $device->exists ? 'Ubah Perangkat' : 'Tambah Perangkat')
@section('heading', 'Perangkat')
@section('content')
<x-page-head :title="$device->exists ? 'Ubah Perangkat' : 'Tambah Perangkat'" />
<form method="POST" action="{{ $device->exists ? route('customer.devices.update', $device->id) : route('customer.devices.store') }}" class="glass p-6 max-w-2xl space-y-4 fade-up">
    @csrf @if ($device->exists) @method('PUT') @endif
    <div class="grid sm:grid-cols-2 gap-4">
        <x-field label="Kategori" name="category_id" type="select" required><option value="">- pilih -</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $device->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</x-field>
        @php
            $customBrand = $device->brand && ! $device->brand->is_active;
            $brandValue = old('brand_id', $customBrand ? 'other' : $device->brand_id);
        @endphp
        <div>
            <x-field label="Merek" name="brand_id" type="select" data-brand-filter><option value="">- tidak diketahui -</option>@foreach ($brands as $b)<option value="{{ $b->id }}" data-cats="{{ $b->categories->pluck('id')->implode(',') }}" @selected((string) $brandValue === (string) $b->id)>{{ $b->name }}</option>@endforeach<option value="other" @selected($brandValue === 'other')>Lainnya (isi sendiri)</option></x-field>
        </div>
    </div>
    <div data-show-if="brand_id=other" class="hidden">
        <x-field label="Nama merek" name="brand_other" :value="$customBrand ? $device->brand->name : null" placeholder="Contoh: Axioo, Zyrex, Advan" maxlength="100" hint="Tulis merek perangkat Anda jika tidak ada di daftar." />
    </div>
    <x-field label="Model / Tipe" name="model" :value="$device->model" required />
    <x-field label="Nomor Seri" name="serial_number" :value="$device->serial_number" />
    <x-field label="Keterangan" name="description" type="textarea" :value="$device->description" />
    <div class="flex gap-3"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn" href="{{ route('customer.devices.index') }}">Batal</a></div>
</form>
@endsection
