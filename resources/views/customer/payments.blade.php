@extends('layouts.app')
@section('title', 'Pembayaran')
@section('heading', 'Pembayaran')
@section('content')
<x-page-head title="Pembayaran" sub="Riwayat semua pembayaran dan statusnya." />
<div class="space-y-3">
    @forelse ($payments as $p)
        <div class="glass p-5 reveal">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-display font-bold">{{ $p->payment_code }} <span class="text-muted font-normal">· @rp($p->amount)</span></p>
                    <p class="text-sm text-muted">
                        <a class="text-brand2 font-semibold" href="{{ route('customer.tracking.show', $p->serviceOrder) }}">{{ $p->serviceOrder->ticket_number }}</a>
                        · {{ $p->channel?->name ?? $p->payment_method->label() }} · {{ ($p->paid_at ?? $p->created_at)->translatedFormat('d M Y H:i') }}
                    </p>
                </div>
                <span class="badge badge-{{ $p->payment_status->color() }}">{{ $p->payment_status->label() }}</span>
            </div>
            @if ($p->payment_status === \App\Enums\PaymentStatus::Failed && $p->reject_reason)
                <p class="mt-3 text-sm rounded-xl px-3 py-2" style="background:rgba(251,113,133,.1);color:#fb7185"><b>Alasan ditolak:</b> {{ $p->reject_reason }}</p>
            @endif
            <div class="flex flex-wrap gap-4 mt-3 text-sm">
                @if ($p->hasProof())<a class="text-brand2 font-semibold" href="{{ route('files.payment-proof', $p->id) }}" target="_blank" rel="noopener noreferrer">Lihat bukti</a>@endif
                @if ($p->payment_status === \App\Enums\PaymentStatus::Failed)<a class="text-brand2 font-semibold" href="{{ route('customer.bills.show', $p->serviceOrder) }}">Kirim ulang</a>@endif
            </div>
        </div>
    @empty
        <div class="glass p-12 text-center text-muted"><x-icon name="wallet" class="w-12 h-12 mx-auto mb-3 opacity-50" />Belum ada pembayaran.</div>
    @endforelse
</div>
{{ $payments->links() }}
@endsection
