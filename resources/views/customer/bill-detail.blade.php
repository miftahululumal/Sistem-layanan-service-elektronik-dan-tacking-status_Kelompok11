@extends('layouts.app')
@section('title', 'Bayar '.$order->ticket_number)
@section('heading', 'Tagihan')
@push('head')<link rel="stylesheet" href="{{ asset('pay-manual.css') }}?v={{ @filemtime(public_path('pay-manual.css')) }}">@endpush
@push('scripts')<script src="{{ asset('qrcode.js') }}" defer></script><script src="{{ asset('pay-manual.js') }}?v={{ @filemtime(public_path('pay-manual.js')) }}" defer></script>@endpush
@section('content')
<x-page-head :title="$order->ticket_number" :sub="$order->device->full_name.' · '.$order->serviceType->name">
    <x-status-badge :status="$order->current_status" />
    <a class="btn btn-sm" href="{{ route('customer.bills.index') }}">&larr; Tagihan</a>
</x-page-head>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="space-y-6">
        @include('partials.order-payments')
        <a class="btn w-full" href="{{ route('customer.tracking.show', $order) }}"><x-icon name="ticket" class="w-4 h-4" />Lihat tracking tiket</a>
    </div>
    <div>
        @include('partials.manual-payment', ['returnTo' => 'bills'])
    </div>
</div>
@endsection
