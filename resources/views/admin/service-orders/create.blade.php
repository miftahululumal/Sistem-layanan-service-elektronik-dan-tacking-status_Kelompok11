@extends('layouts.app')
@section('title', 'Catat Service Offline')
@section('heading', 'Service Offline')
@section('content')
<x-page-head title="Catat Service Offline" sub="Pelanggan datang langsung membawa perangkat." />
<form method="POST" action="{{ route('admin.service-orders.store') }}" enctype="multipart/form-data" class="space-y-6 max-w-4xl">
    @csrf
    <div class="glass p-6 space-y-4">
        <h3 class="font-semibold flex items-center gap-2"><x-icon name="user" class="w-5 h-5 text-brand2" />Pelanggan</h3>
        <div class="flex gap-6 text-sm">
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="customer_mode" value="new" class="accent-indigo-500" @checked(old('customer_mode', 'new') === 'new')> Pelanggan baru (tanpa akun)</label>
            <label class="flex items-center gap-2 cursor-pointer"><input type="radio" name="customer_mode" value="existing" class="accent-indigo-500" @checked(old('customer_mode') === 'existing')> Pelanggan terdaftar</label>
        </div>
        <div data-show-if="customer_mode=existing" class="hidden">
            <x-field label="Pilih pelanggan" name="customer_id" type="select"><option value="">- cari/pilih -</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id') == $c->id)>{{ $c->customer_code }} · {{ $c->name }} ({{ $c->phone }})</option>@endforeach</x-field>
        </div>
        <div data-show-if="customer_mode=new" class="grid sm:grid-cols-2 gap-4">
            <x-field label="Nama" name="customer_name" /><x-field label="Telepon" name="customer_phone" />
            <x-field label="Email" name="customer_email" type="email" /><x-field label="Alamat" name="customer_address" />
        </div>
    </div>
    <div class="glass p-6 space-y-4">
        <h3 class="font-semibold flex items-center gap-2"><x-icon name="laptop" class="w-5 h-5 text-brand2" />Perangkat &amp; Keluhan</h3>
        <div class="grid sm:grid-cols-2 gap-4">
            <x-field label="Kategori" name="category_id" type="select" required><option value="">- pilih -</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</x-field>
            <x-field label="Merek" name="brand_id" type="select" data-brand-filter><option value="">- tidak diketahui -</option>@foreach ($brands as $b)<option value="{{ $b->id }}" data-cats="{{ $b->categories->pluck('id')->implode(',') }}" @selected((string) old('brand_id') === (string) $b->id)>{{ $b->name }}</option>@endforeach<option value="other" @selected(old('brand_id') === 'other')>Lainnya (isi sendiri)</option></x-field>
            <x-field label="Model / Tipe" name="model" required /><x-field label="Nomor Seri" name="serial_number" />
        </div>
        <div data-show-if="brand_id=other" class="hidden">
            <x-field label="Nama merek" name="brand_other" placeholder="Contoh: Axioo, Zyrex, Advan" maxlength="100" hint="Tulis merek jika tidak ada di daftar." />
        </div>
        <x-field label="Kondisi awal / kelengkapan" name="device_description" type="textarea" rows="2" />
        <x-field label="Jenis Layanan" name="service_type_id" type="select" required><option value="">- pilih -</option>@foreach ($serviceTypes as $t)<option value="{{ $t->id }}" @selected(old('service_type_id') == $t->id)>{{ $t->name }}</option>@endforeach</x-field>
        <x-field label="Keluhan" name="complaint" type="textarea" rows="4" required />
        <div><label class="label">Foto kondisi awal (maks. 5)</label><input class="input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-preview="#prev">@foreach ($errors->get('images.*') as $m)<p class="err">{{ $m[0] }}</p>@endforeach<div id="prev" class="grid grid-cols-3 sm:grid-cols-5 gap-2 mt-3"></div></div>
    </div>
    <div class="flex gap-3"><button class="btn btn-primary" type="submit"><x-icon name="ticket" class="w-4 h-4" />Simpan &amp; Terbitkan Tiket</button><a class="btn" href="{{ route('admin.service-orders.index') }}">Batal</a></div>
</form>
@endsection
