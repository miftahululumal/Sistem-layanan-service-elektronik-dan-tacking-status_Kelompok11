@extends('layouts.app')
@section('title', 'Tugas Saya')
@section('heading', 'Tugas Saya')
@section('content')
<x-page-head title="Tugas Saya" sub="Hanya order yang ditugaskan kepada Anda." />
<form method="GET" class="glass p-3 mb-4 flex gap-2"><select class="input" name="status" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Enums\ServiceStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select><button class="btn" type="submit">Filter</button></form>
<div class="glass overflow-x-auto"><table class="tbl"><thead><tr><th>Tiket</th><th>Perangkat</th><th>Keluhan</th><th>Status</th><th></th></tr></thead><tbody>
@forelse ($orders as $o)<tr><td class="font-semibold">{{ $o->ticket_number }}</td><td>{{ $o->device->full_name }}</td><td class="text-muted max-w-xs truncate">{{ $o->complaint }}</td><td><x-status-badge :status="$o->current_status" /></td><td class="text-right"><a class="btn btn-sm" href="{{ route('technician.tasks.show', $o) }}"><x-icon name="eye" class="w-3.5 h-3.5" />Buka</a></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-8">Belum ada tugas.</td></tr>@endforelse
</tbody></table></div>
{{ $orders->links() }}
@endsection
