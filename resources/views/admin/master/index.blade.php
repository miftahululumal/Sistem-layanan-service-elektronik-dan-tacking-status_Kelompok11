@extends('layouts.app')
@section('title', $meta['title'])
@section('heading', 'Data Master')
@section('content')
@php
    $route = $meta['route'];
    $isBrand = $route === 'brands';
    $extra = $isBrand ? 1 : 0;      // kolom tambahan "Kategori" khusus merek
@endphp
<x-page-head :title="$meta['title']" sub="Kelola data master. Data yang masih dipakai transaksi hanya bisa dinonaktifkan." />
@if ($isBrand)
    <p class="text-sm text-muted mb-4 -mt-3">Centang <b>kategori</b> tempat merek itu dipakai. Pelanggan yang memilih kategori <i>Laptop</i> hanya melihat merek yang dicentang untuk Laptop. Merek yang <b>belum dipetakan</b> tidak akan tampil di daftar pilihan. Merek berstatus <b>Nonaktif</b> bisa jadi tambahan dari pelanggan (pilihan "Lainnya"); klik <b>Aktifkan</b> agar muncul untuk semua pelanggan.</p>
@endif
<form method="POST" action="{{ route('admin.'.$route.'.store') }}" class="glass p-5 mb-5 grid sm:grid-cols-{{ count($meta['fields']) + 1 }} gap-3 items-end">
    @csrf
    @foreach ($meta['fields'] as $f => $cfg)
        <x-field :label="$cfg['label']" :name="$f" :type="$cfg['type']" :required="$f === 'name'" />
    @endforeach
    <button class="btn btn-primary" type="submit"><x-icon name="plus" class="w-4 h-4" />Tambah</button>
    @if ($isBrand)
        <div style="grid-column: 1 / -1">
            <label class="label">Berlaku untuk kategori</label>
            <div class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach ($categories as $c)
                    <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" class="accent-indigo-500" @checked(in_array($c->id, (array) old('category_ids', [])))> {{ $c->name }}</label>
                @endforeach
            </div>
        </div>
    @endif
</form>
<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr>@foreach ($meta['fields'] as $cfg)<th>{{ $cfg['label'] }}</th>@endforeach @if ($isBrand)<th>Kategori</th>@endif<th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($items as $it)
        <tr id="row-{{ $it->id }}">
            @foreach ($meta['fields'] as $f => $cfg)<td>{{ $f === 'base_price' ? \App\Support\Fmt::rp($it->$f) : $it->$f }}</td>@endforeach
            @if ($isBrand)
                <td>
                    @forelse ($it->categories as $c)<span class="badge badge-sky" style="margin:0 .25rem .25rem 0">{{ $c->name }}</span>@empty<span class="badge badge-amber">Belum dipetakan</span>@endforelse
                </td>
            @endif
            <td><span class="badge badge-{{ $it->is_active ? 'emerald' : 'slate' }}">{{ $it->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="text-right whitespace-nowrap">
                <button type="button" class="btn btn-sm" data-toggle="#edit-{{ $it->id }}"><x-icon name="edit" class="w-3.5 h-3.5" />Ubah</button>
                <form class="inline" method="POST" action="{{ route('admin.'.$route.'.toggle', $it->id) }}">@csrf @method('PATCH')<button class="btn btn-sm {{ $it->is_active ? 'btn-danger' : 'btn-ok' }}" type="submit">{{ $it->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                <form class="inline" method="POST" action="{{ route('admin.'.$route.'.destroy', $it->id) }}" data-confirm="Hapus {{ strtolower($meta['title']) }} '{{ $it->name }}'?">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit"><x-icon name="trash" class="w-3.5 h-3.5" />Hapus</button></form>
            </td>
        </tr>
        <tr id="edit-{{ $it->id }}" class="hidden"><td colspan="{{ count($meta['fields']) + 2 + $extra }}">
            <form method="POST" action="{{ route('admin.'.$route.'.update', $it->id) }}" class="grid sm:grid-cols-{{ count($meta['fields']) + 1 }} gap-3 items-end">
                @csrf @method('PUT')
                @foreach ($meta['fields'] as $f => $cfg)<x-field :label="$cfg['label']" :name="$f" :type="$cfg['type']" :value="$it->$f" />@endforeach
                <button class="btn btn-primary" type="submit">Simpan</button>
                @if ($isBrand)
                    <div style="grid-column: 1 / -1">
                        <label class="label">Berlaku untuk kategori</label>
                        <div class="flex flex-wrap gap-x-5 gap-y-2">
                            @foreach ($categories as $c)
                                <label class="flex items-center gap-2 text-sm cursor-pointer"><input type="checkbox" name="category_ids[]" value="{{ $c->id }}" class="accent-indigo-500" @checked($it->categories->contains('id', $c->id))> {{ $c->name }}</label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </form>
        </td></tr>
    @endforeach
    </tbody>
</table></div>
{{ $items->links() }}
@endsection
