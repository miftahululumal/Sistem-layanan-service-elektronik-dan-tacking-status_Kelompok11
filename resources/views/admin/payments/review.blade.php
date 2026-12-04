@extends('layouts.app')
@section('title', 'Periksa '.$payment->payment_code)
@section('heading', 'Periksa Pembayaran')
@push('head')<link rel="stylesheet" href="{{ asset('pay-manual.css') }}?v={{ @filemtime(public_path('pay-manual.css')) }}">@endpush
@push('scripts')<script src="{{ asset('pay-manual.js') }}?v={{ @filemtime(public_path('pay-manual.js')) }}" defer></script>@endpush
@section('content')
@php
    $pending = $payment->payment_status === \App\Enums\PaymentStatus::Pending;
    $isCash = $payment->payment_method === \App\Enums\PaymentMethod::Cash;
@endphp
<x-page-head :title="$payment->payment_code" :sub="'Tiket '.$order->ticket_number.' · '.$order->customer->name">
    <span class="badge badge-{{ $payment->payment_status->color() }}">{{ $payment->payment_status->label() }}</span>
    <a class="btn btn-sm" href="{{ route('admin.payments.index') }}">&larr; Daftar</a>
</x-page-head>

<div class="grid lg:grid-cols-2 gap-6">
    {{-- Bukti --}}
    <div class="space-y-4">
        @if ($payment->hasProof())
            <a class="pm-proof block" href="{{ route('files.payment-proof', $payment->id) }}" target="_blank" rel="noopener noreferrer" title="Buka ukuran penuh"><img src="{{ route('files.payment-proof', $payment->id) }}" alt="Bukti pembayaran"></a>
            <p class="text-xs text-muted text-center">Klik gambar untuk membuka ukuran penuh di tab baru.</p>
        @else
            @if ($isCash)
                <div class="glass p-8 text-center">
                    <span class="w-16 h-16 mx-auto rounded-2xl bg-gradient-brand text-white grid place-items-center mb-3"><x-icon name="home" class="w-8 h-8" /></span>
                    <h3 class="font-semibold text-lg">Pembayaran tunai di toko</h3>
                    <p class="text-sm text-muted mt-1">Pelanggan menyatakan sudah membayar tunai di kasir. Tidak ada bukti unggahan — cek langsung uang/kas toko sebelum menyetujui.</p>
                </div>
            @else
                <div class="glass p-8 text-center text-muted">Pembayaran ini tidak memiliki bukti unggahan.</div>
            @endif
        @endif
    </div>

    <div class="space-y-4">
        <div class="glass p-5">
            <h3 class="font-semibold mb-3">Data yang diajukan pelanggan</h3>
            <dl class="kv">
                <dt>Nominal</dt><dd class="font-display text-xl font-bold">@rp($payment->amount)</dd>
                <dt>Metode</dt><dd>{{ $payment->channel?->name ?? $payment->payment_method->label() }} @if ($payment->channel)<span class="text-muted">({{ $payment->channel->type->label() }})</span>@endif</dd>
                @if ($payment->channel?->account_number)<dt>Tujuan</dt><dd>{{ $payment->channel->account_number }} a.n. {{ $payment->channel->account_name }}</dd>@endif
                <dt>Nama pengirim</dt><dd>{{ $payment->sender_name ?: '-' }}</dd>
                <dt>Waktu bayar</dt><dd>{{ $payment->transfer_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                <dt>Dikirim</dt><dd>{{ $payment->created_at->translatedFormat('d M Y H:i') }}</dd>
                @if ($payment->notes)<dt>Catatan</dt><dd>{{ $payment->notes }}</dd>@endif
            </dl>
        </div>

        <div class="glass p-5">
            <h3 class="font-semibold mb-3">Tagihan tiket ini</h3>
            <dl class="kv"><dt>Biaya final</dt><dd>@rp($pay['final'])</dd><dt>Sudah diterima</dt><dd class="text-emerald-400">@rp($pay['paid'])</dd><dt>Sisa tagihan</dt><dd class="text-amber-400 font-bold">@rp($pay['balance'])</dd></dl>
            <a class="text-brand2 text-sm font-semibold" href="{{ route('admin.service-orders.show', $order) }}">Buka detail order &rarr;</a>
        </div>

        @if ($pending)
            <div class="glass p-5">
                <h3 class="font-semibold mb-3 flex items-center gap-2"><x-icon name="shield" class="w-5 h-5 text-brand2" />Cek dulu sebelum menerima</h3>
                <ul class="pm-check">
                    @if ($isCash)
                        <li><x-icon name="check" />Uang tunai <b>benar-benar sudah diterima</b> di kasir untuk tiket ini.</li>
                        <li><x-icon name="check" />Nominal yang diterima <b>sesuai</b> dengan yang diajukan (ubah di bawah bila berbeda).</li>
                        <li><x-icon name="check" />Setelah disetujui dan lunas, status order dapat diubah menjadi <b>Sudah Diambil</b>.</li>
                    @else
                        <li><x-icon name="check" />Dana <b>benar-benar sudah masuk</b> di mutasi rekening / aplikasi e-wallet toko (jangan hanya percaya screenshot).</li>
                        <li><x-icon name="check" />Nominal, nama pengirim, dan waktu di bukti <b>sesuai</b> dengan mutasi.</li>
                        <li><x-icon name="check" />Bukti tidak tampak diedit, buram, atau berasal dari transaksi lain.</li>
                    @endif
                </ul>
            </div>

            <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="glass p-5 space-y-3" data-confirm="{{ $isCash ? 'Uang tunai sudah diterima di kasir? Pembayaran akan dicatat sebagai diterima.' : 'Dana sudah masuk dan bukti valid? Pembayaran akan dicatat sebagai diterima.' }}">
                @csrf
                <h3 class="font-semibold">Terima pembayaran</h3>
                <x-field label="Nominal yang benar-benar masuk (Rp)" name="received_amount" type="number" min="1" step="1" :value="(int) $payment->amount" hint="Ubah bila nominal di mutasi berbeda dari yang diajukan." />
                <button class="btn btn-ok w-full py-3" type="submit"><x-icon name="check" class="w-4 h-4" />{{ $isCash ? 'Uang sudah diterima — Terima' : 'Dana sudah masuk — Terima' }}</button>
            </form>

            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="glass p-5 space-y-2" data-confirm="Tolak bukti pembayaran ini? Pelanggan akan diberi tahu alasannya.">
                @csrf
                <h3 class="font-semibold">Tolak bukti</h3>
                <div class="pm-chips">
                    <button type="button" data-fill="{{ $isCash ? 'Uang tunai belum diterima di kasir.' : 'Dana belum masuk ke rekening/e-wallet toko.' }}">{{ $isCash ? 'Uang belum diterima' : 'Dana belum masuk' }}</button>
                    <button type="button" data-fill="Nominal pada bukti tidak sesuai dengan yang diajukan.">Nominal tidak sesuai</button>
                    <button type="button" data-fill="Bukti tidak valid atau diduga palsu/diedit.">Bukti tidak valid</button>
                    <button type="button" data-fill="Bukti buram / tidak terbaca. Mohon kirim ulang yang jelas.">Bukti buram</button>
                </div>
                <x-field name="reason" type="textarea" rows="2" required placeholder="Alasan penolakan (dibaca pelanggan)" />
                <button class="btn btn-danger w-full" type="submit"><x-icon name="x" class="w-4 h-4" />Tolak</button>
            </form>
        @else
            <div class="glass p-5">
                <h3 class="font-semibold mb-2">Hasil pemeriksaan</h3>
                <p class="text-sm">Diproses oleh <b>{{ $payment->reviewedBy?->name ?? $payment->receivedBy?->name ?? 'admin' }}</b> pada {{ ($payment->reviewed_at ?? $payment->paid_at)?->translatedFormat('d M Y H:i') }}.</p>
                @if ($payment->reject_reason)<div class="pm-reject mt-3"><b>Alasan penolakan:</b> {{ $payment->reject_reason }}</div>@endif
            </div>
        @endif
    </div>
</div>
@endsection
