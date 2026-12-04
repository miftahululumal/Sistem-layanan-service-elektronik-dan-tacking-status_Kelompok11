@extends('layouts.app')
@section('title', 'Teknisi')
@section('heading', 'Teknisi')
@section('content')
<x-page-head title="Data Teknisi"><a href="{{ route('admin.technicians.create') }}" class="btn btn-primary"><x-icon name="plus" class="w-4 h-4" />Tambah Teknisi</a></x-page-head>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    @foreach ($technicians as $i => $t)
        <div class="glass p-5 reveal glass-hover tilt" style="--d: {{ $i % 3 }}">
            <div class="flex items-center gap-3"><span class="w-12 h-12 rounded-2xl bg-gradient-brand text-white grid place-items-center font-bold text-lg">{{ strtoupper(mb_substr($t->user->name, 0, 1)) }}</span>
                <div class="min-w-0"><p class="font-semibold truncate">{{ $t->user->name }}</p><p class="text-xs text-muted">{{ $t->technician_code }} · {{ $t->specialization ?: 'Umum' }}</p></div></div>
            <div class="flex flex-wrap gap-2 mt-4 text-xs"><span class="badge badge-{{ $t->user->is_active ? 'emerald' : 'rose' }}">{{ $t->user->is_active ? 'Aktif' : 'Nonaktif' }}</span><span class="badge badge-slate">{{ $t->availability }}</span><span class="badge badge-sky">{{ $t->active_count }} tugas aktif</span></div>
            <a class="btn btn-sm mt-4" href="{{ route('admin.technicians.edit', $t) }}"><x-icon name="edit" class="w-3.5 h-3.5" />Ubah</a>
        </div>
    @endforeach
</div>
{{ $technicians->links() }}
@endsection
