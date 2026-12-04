@extends('layouts.app')
@section('title', $order->ticket_number)
@section('heading', 'Detail Order (read-only)')
@section('content')
<x-page-head :title="$order->ticket_number" :sub="$order->customer->name.' · '.$order->device->full_name"><x-status-badge :status="$order->current_status" /><a class="btn btn-sm" href="{{ route('owner.reports.index') }}">&larr; Laporan</a></x-page-head>
<div class="grid xl:grid-cols-2 gap-6">
    <div class="space-y-6">@include('partials.order-summary') @include('partials.order-diagnostics') @include('partials.order-images')</div>
    <div class="space-y-6">@include('partials.order-payments', ['payments' => $order->payments]) @include('partials.order-timeline')</div>
</div>
@endsection
