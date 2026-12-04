@extends('layouts.app')
@section('title', 'Ajukan Service')
@section('heading', 'Ajukan Service')
@section('content')
<x-page-head title="Ajukan Service Online" sub="Isi keluhan perangkat Anda. Admin akan mengonfirmasi pengajuan." />
@if ($devices->isEmpty())
    <div class="glass p-10 text-center max-w-xl"><x-icon name="laptop" class="w-12 h-12 mx-auto mb-3 text-brand2" /><p class="mb-4">Tambahkan perangkat terlebih dahulu.</p><a href="{{ route('customer.devices.create') }}" class="btn btn-primary">Tambah Perangkat</a></div>
@else
<form method="POST" action="{{ route('customer.service-orders.store') }}" enctype="multipart/form-data" class="glass p-6 max-w-3xl space-y-4 fade-up">
    @csrf
    <div class="grid sm:grid-cols-2 gap-4">
        <x-field label="Perangkat" name="device_id" type="select" required><option value="">- pilih perangkat -</option>@foreach ($devices as $d)<option value="{{ $d->id }}" @selected(old('device_id') == $d->id)>{{ $d->full_name }}</option>@endforeach</x-field>
        <x-field label="Jenis Layanan" name="service_type_id" type="select" required><option value="">- pilih layanan -</option>@foreach ($serviceTypes as $t)<option value="{{ $t->id }}" @selected((string) old('service_type_id') === (string) $t->id)>{{ $t->name }} (mulai @rp($t->base_price))</option>@endforeach<option value="other" @selected(old('service_type_id') === 'other')>Lainnya (tulis sendiri)</option></x-field>
    </div>
    <div data-show-if="service_type_id=other" class="hidden">
        <x-field label="Jenis layanan / kerusakan Anda" name="service_other" placeholder="Contoh: Ganti engsel laptop, layar bergaris, bunyi berisik" maxlength="100" hint="Tulis jenis layanan atau kerusakan yang tidak ada di daftar." />
    </div>
    <x-field label="Keluhan" name="complaint" type="textarea" rows="5" required hint="Jelaskan gejala sedetail mungkin (min. 10 karakter)." />
    <div>
        <label class="label">Foto pendukung (maks. 5, JPG/PNG/WEBP, 4 MB)</label>
        <input class="input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="#preview">
        @error('images')<p class="err">{{ $message }}</p>@enderror @foreach ($errors->get('images.*') as $m)<p class="err">{{ $m[0] }}</p>@endforeach
        <div id="preview" class="grid grid-cols-3 sm:grid-cols-5 gap-2 mt-3"></div>
    </div>
    <div class="flex gap-3"><button class="btn btn-primary" type="submit"><x-icon name="ticket" class="w-4 h-4" />Kirim Pengajuan</button><a class="btn" href="{{ route('customer.dashboard') }}">Batal</a></div>
</form>
@endif
@endsection
