@extends('layouts.app')
@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')
@section('content')
<x-page-head title="Notifikasi"><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-sm" type="submit"><x-icon name="check" class="w-4 h-4" />Tandai semua dibaca</button></form></x-page-head>
<div class="space-y-2 max-w-3xl">
    @forelse ($notifications as $n)
        <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
            <button type="submit" class="glass p-4 w-full text-left flex gap-3 glass-hover {{ $n->read_at ? 'opacity-70' : '' }}">
                <span class="w-10 h-10 rounded-xl bg-surface2 grid place-items-center text-brand2 shrink-0"><x-icon name="bell" class="w-5 h-5" /></span>
                <span class="min-w-0"><span class="font-semibold flex items-center gap-2">@if (! $n->read_at)<span class="w-2 h-2 rounded-full bg-brand2"></span>@endif{{ $n->title }}</span><span class="block text-sm text-muted">{{ $n->message }}</span><span class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span></span>
            </button>
        </form>
    @empty
        <div class="glass p-12 text-center text-muted"><x-icon name="bell" class="w-12 h-12 mx-auto mb-3 opacity-50" />Belum ada notifikasi.</div>
    @endforelse
</div>
{{ $notifications->links() }}
@endsection
