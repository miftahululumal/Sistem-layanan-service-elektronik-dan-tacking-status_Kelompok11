@extends('layouts.app')
@section('title', 'Metode Pembayaran')
@section('heading', 'Metode Pembayaran')
@push('head')<link rel="stylesheet" href="{{ asset('pay-manual.css') }}?v={{ @filemtime(public_path('pay-manual.css')) }}">@endpush
@push('scripts')<script src="{{ asset('pay-manual.js') }}?v={{ @filemtime(public_path('pay-manual.js')) }}" defer></script>@endpush
@section('content')
<x-page-head title="Metode Pembayaran" sub="Isi sendiri nomor rekening, e-wallet, atau QRIS toko. Pelanggan akan melihat dan memilihnya saat membayar."><a class="btn btn-sm" href="{{ route('admin.payments.index') }}">&larr; Verifikasi Pembayaran</a></x-page-head>

<form method="POST" action="{{ route('admin.payment-channels.store') }}" enctype="multipart/form-data" class="glass p-5 mb-6 space-y-4">
    @csrf
    <h3 class="font-semibold flex items-center gap-2"><x-icon name="plus" class="w-5 h-5 text-brand2" />Tambah metode baru</h3>
    <div class="grid sm:grid-cols-2 gap-4">
        <x-field label="Jenis" name="type" type="select" required data-type-select>@foreach ($types as $t)<option value="{{ $t->value }}" @selected(old('type', 'bank') === $t->value)>{{ $t->label() }}</option>@endforeach</x-field>
        <x-field label="Nama (mis. BCA, DANA, QRIS Toko)" name="name" required />
        <div data-types="bank,ewallet,qris"><x-field label="Atas nama (wajib untuk bank & e-wallet)" name="account_name" placeholder="Nama pemilik rekening / akun / merchant" /></div>
        <div data-types="bank,ewallet"><x-field label="Nomor rekening / nomor HP e-wallet" name="account_number" inputmode="numeric" placeholder="Hanya angka" /></div>
        <div data-types="qris" class="hidden sm:col-span-2">
            <label class="label">Gambar QRIS</label><input class="input" type="file" name="qr_image" accept="image/jpeg,image/png,image/webp">
            @error('qr_image')<p class="err">{{ $message }}</p>@enderror
        </div>
    </div>
    <x-field label="Petunjuk untuk pelanggan (opsional)" name="instructions" type="textarea" rows="2" placeholder="Mis. Transfer sesuai nominal tagihan. Untuk bayar di toko: alamat & jam buka." />
    <x-field label="Urutan tampil (kecil = lebih atas)" name="sort_order" type="number" min="0" max="999" value="0" class="max-w-[200px]" />
    <button class="btn btn-primary" type="submit">Simpan Metode</button>
</form>

<div class="grid md:grid-cols-2 gap-5">
    @forelse ($channels as $ch)
        <div class="glass p-5 {{ $ch->is_active ? '' : 'opacity-60' }}">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-11 h-11 rounded-2xl bg-gradient-brand text-white grid place-items-center"><x-icon :name="$ch->type->icon()" class="w-5 h-5" /></span>
                    <div><p class="font-semibold">{{ $ch->name }}</p><p class="text-xs text-muted">{{ $ch->type->label() }}</p></div>
                </div>
                <span class="badge badge-{{ $ch->is_active ? 'emerald' : 'slate' }}">{{ $ch->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <div class="mt-3 text-sm space-y-1">
                @if ($ch->account_number)<p class="font-mono text-base">{{ $ch->account_number }}</p>@endif
                @if ($ch->account_name)<p class="text-muted">a.n. {{ $ch->account_name }}</p>@endif
                @if ($ch->qr_path)<div class="pm-qr-sm"><img src="{{ route('files.channel-qr', $ch) }}" alt="QR {{ $ch->name }}" loading="lazy"></div>@endif
                @if ($ch->instructions)<p class="text-muted whitespace-pre-line">{{ $ch->instructions }}</p>@endif
            </div>
            <div class="flex flex-wrap gap-2 mt-4">
                <button type="button" class="btn btn-sm" data-toggle="#edit-ch-{{ $ch->id }}"><x-icon name="edit" class="w-3.5 h-3.5" />Ubah</button>
                <form method="POST" action="{{ route('admin.payment-channels.toggle', $ch) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $ch->is_active ? 'btn-danger' : 'btn-ok' }}" type="submit">{{ $ch->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                <form method="POST" action="{{ route('admin.payment-channels.destroy', $ch) }}" data-confirm="Hapus metode pembayaran '{{ $ch->name }}'?">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit"><x-icon name="trash" class="w-3.5 h-3.5" />Hapus</button></form>
            </div>

            <form id="edit-ch-{{ $ch->id }}" class="hidden mt-4 space-y-3 border-t border-line pt-4" method="POST" action="{{ route('admin.payment-channels.update', $ch) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <x-field label="Nama" name="name" :value="$ch->name" required />
                @if ($ch->type->needsAccount())
                    <x-field label="Atas nama" name="account_name" :value="$ch->account_name" required />
                    <x-field label="Nomor rekening / HP" name="account_number" :value="$ch->account_number" required />
                @endif
                @if ($ch->type === \App\Enums\PaymentChannelType::Qris)
                    <x-field label="Atas nama (opsional)" name="account_name" :value="$ch->account_name" />
                    <div><label class="label">Ganti gambar QRIS (opsional)</label><input class="input" type="file" name="qr_image" accept="image/jpeg,image/png,image/webp"></div>
                    <div><label class="label">Teks QRIS statis (nominal otomatis)</label><textarea class="input font-mono text-xs" name="qris_payload" rows="3" maxlength="700">{{ old('qris_payload', $ch->qris_payload) }}</textarea>@error('qris_payload')<p class="err">{{ $message }}</p>@enderror</div>
                @endif
                <x-field label="Petunjuk" name="instructions" type="textarea" rows="2" :value="$ch->instructions" />
                <x-field label="Urutan" name="sort_order" type="number" min="0" max="999" :value="$ch->sort_order" />
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
            </form>
        </div>
    @empty
        <div class="glass p-10 text-center text-muted md:col-span-2">Belum ada metode. Tambahkan di atas.</div>
    @endforelse
</div>
@endsection
