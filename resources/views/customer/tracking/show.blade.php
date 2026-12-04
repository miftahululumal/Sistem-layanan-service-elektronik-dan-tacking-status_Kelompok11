@extends('layouts.app')
@section('title', 'Tracking '.$order->ticket_number)
@section('heading', 'Tracking Service')
@section('content')
@push('head')<link rel="stylesheet" href="{{ asset('pay-manual.css') }}?v={{ @filemtime(public_path('pay-manual.css')) }}">@endpush
@push('scripts')<script src="{{ asset('qrcode.js') }}" defer></script><script src="{{ asset('pay-manual.js') }}?v={{ @filemtime(public_path('pay-manual.js')) }}" defer></script>@endpush
@php $stage = $t['stage']; $last = count($t['stages']) - 1; @endphp
<div class="glass p-6 mb-6 fade-up">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs uppercase tracking-widest text-muted">Nomor Tiket</p>
            <h1 class="text-3xl font-bold text-gradient">{{ $order->ticket_number }}</h1>
            <p class="text-sm text-muted mt-1">{{ $order->device->full_name }} · {{ $order->serviceType->name }}</p>
        </div>
        <div class="text-right"><x-status-badge :status="$order->current_status" /><p class="text-xs text-muted mt-2">Progres {{ $order->current_status->progress() }}%</p></div>
    </div>
    <div class="progress mt-5"><span data-w="{{ $order->current_status->progress() }}"></span></div>
    @if ($stage >= 0)
        <div class="stepper mt-3" style="--n: {{ count($t['stages']) }}" data-p="{{ $stage / $last }}">
            @foreach ($t['stages'] as $i => [$label, $ic])
                <div class="step {{ ($i < $stage || $stage === $last) ? 'done' : ($i === $stage ? 'current' : '') }}"><span class="c"><x-icon :name="$ic" class="w-5 h-5" /></span>{{ $label }}</div>
            @endforeach
        </div>
    @else
        <div class="badge badge-rose mt-4">Transaksi ini {{ strtolower($order->current_status->label()) }}.</div>
    @endif
</div>

@php $est = $t['pending_estimate']; @endphp
@if ($est)
    @can('respondEstimate', [$order, $est])
    <div class="glass p-6 mb-6 border-amber-400/40 relative overflow-hidden scanline fade-up">
        <h2 class="font-bold text-lg flex items-center gap-2"><x-icon name="alert" class="w-5 h-5 text-amber-400" />Estimasi biaya menunggu persetujuan Anda</h2>
        <div class="grid sm:grid-cols-3 gap-3 my-4 text-center">
            <div class="rounded-2xl border border-line p-3"><p class="text-xs text-muted">Biaya Jasa</p><p class="font-bold">@rp($est->labor_cost)</p></div>
            <div class="rounded-2xl border border-line p-3"><p class="text-xs text-muted">Komponen</p><p class="font-bold">@rp($est->parts_cost)</p></div>
            <div class="rounded-2xl border border-line p-3 bg-surface2"><p class="text-xs text-muted">Total</p><p class="font-display text-xl font-bold text-gradient">@rp($est->total_estimate)</p></div>
        </div>
        <form method="POST" action="{{ route('customer.estimates.respond', [$order, $est->id]) }}" class="space-y-3">
            @csrf
            <x-field name="customer_note" type="textarea" rows="2" placeholder="Catatan untuk admin (opsional)" />
            <div class="flex flex-wrap gap-3">
                <button class="btn btn-ok" name="decision" value="approve" type="submit" data-confirm-btn><x-icon name="check" class="w-4 h-4" />Setujui Estimasi</button>
                <button class="btn btn-danger" name="decision" value="reject" type="submit"><x-icon name="x" class="w-4 h-4" />Tolak</button>
            </div>
        </form>
    </div>
    @endcan
@endif

<div class="grid lg:grid-cols-2 gap-6">
    <div class="space-y-6">
        @include('partials.order-summary')
        @include('partials.order-diagnostics')
        @include('partials.order-images')
    </div>
    <div class="space-y-6">
        @include('partials.manual-payment')
        @include('partials.order-payments', ['payments' => $t['payments']])
        @include('partials.order-timeline')

        @if ($order->review)
            <div class="glass p-5"><h3 class="font-semibold mb-2">Ulasan Anda</h3><div class="flex gap-0.5 text-amber-400">@for ($s = 0; $s < $order->review->rating; $s++)<x-icon name="star" class="w-5 h-5" />@endfor</div><p class="text-sm text-muted mt-2">{{ $order->review->comment }}</p></div>
        @else
            @can('review', $order)
            <form method="POST" action="{{ route('customer.reviews.store', $order) }}" class="glass p-5 space-y-3">
                @csrf
                <h3 class="font-semibold">Beri ulasan</h3>
                <x-field label="Rating" name="rating" type="select" required><option value="">- pilih -</option>@foreach ([5 => '★★★★★ Sangat puas', 4 => '★★★★ Puas', 3 => '★★★ Cukup', 2 => '★★ Kurang', 1 => '★ Buruk'] as $v => $l)<option value="{{ $v }}" @selected(old('rating') == $v)>{{ $l }}</option>@endforeach</x-field>
                <x-field label="Komentar" name="comment" type="textarea" rows="3" />
                <button class="btn btn-primary" type="submit">Kirim Ulasan</button>
            </form>
            @endcan
        @endif
    </div>
</div>
@endsection
