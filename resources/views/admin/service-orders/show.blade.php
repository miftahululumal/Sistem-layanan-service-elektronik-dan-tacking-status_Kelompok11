@extends('layouts.app')
@section('title', $order->ticket_number)
@section('heading', 'Detail Order')
@section('content')
@php $final = $order->current_status->isFinal(); @endphp
<x-page-head :title="$order->ticket_number" :sub="$order->customer->name.' · '.$order->device->full_name">
    <x-status-badge :status="$order->current_status" />
    <a class="btn btn-sm" href="{{ route('admin.service-orders.receipt', $order) }}" target="_blank"><x-icon name="printer" class="w-4 h-4" />Nota</a>
</x-page-head>
<div class="progress mb-6"><span data-w="{{ $order->current_status->progress() }}"></span></div>

<div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        @include('partials.order-summary')

        <div class="glass p-5">
            <h3 class="font-semibold mb-3 flex items-center gap-2"><x-icon name="user" class="w-5 h-5 text-brand2" />Pelanggan</h3>
            <dl class="kv"><dt>Nama</dt><dd>{{ $order->customer->name }} ({{ $order->customer->customer_code }})</dd><dt>Telepon</dt><dd>{{ $order->customer->phone }}</dd><dt>Akun online</dt><dd>{{ $order->customer->user?->email ?? 'Tanpa akun (offline)' }}</dd><dt>Dibuat oleh</dt><dd>{{ $order->creator?->name ?? 'Sistem' }}</dd></dl>
        </div>

        @include('partials.order-diagnostics')
        @include('partials.order-images')
        @include('partials.order-timeline')
    </div>

    <div class="space-y-6">
        @if (! $final)
        {{-- Ubah status --}}
        @if ($nextStatuses->isNotEmpty())
        <form method="POST" action="{{ route('admin.service-orders.status', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Ubah Status</h3>
            <x-field name="status" type="select" required>@foreach ($nextStatuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</x-field>
            <x-field name="note" type="textarea" rows="2" placeholder="Catatan (tampil di riwayat pelanggan)" />
            <button class="btn btn-primary w-full" type="submit">Perbarui Status</button>
        </form>
        @endif

        {{-- Penugasan --}}
        @if ($order->current_status !== \App\Enums\ServiceStatus::PendingConfirmation && ! in_array($order->current_status, [\App\Enums\ServiceStatus::Completed, \App\Enums\ServiceStatus::ReadyForPickup], true))
        <form method="POST" action="{{ route('admin.service-orders.assign', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Penugasan Teknisi</h3>
            <p class="text-sm text-muted">Aktif: <b class="text-fg">{{ $order->assignments->firstWhere('assignment_status', \App\Enums\AssignmentStatus::Active)?->technician->user->name ?? 'belum ditugaskan' }}</b></p>
            <x-field name="technician_id" type="select" required><option value="">- pilih teknisi -</option>@foreach ($technicians as $t)<option value="{{ $t->id }}">{{ $t->user->name }} ({{ $t->availability }})</option>@endforeach</x-field>
            <x-field name="notes" placeholder="Catatan penugasan" />
            <button class="btn w-full" type="submit">Tugaskan</button>
        </form>
        @endif

        {{-- Estimasi oleh admin --}}
        @if ($order->diagnostics->isNotEmpty() && in_array($order->current_status, [\App\Enums\ServiceStatus::Inspecting, \App\Enums\ServiceStatus::Repairing, \App\Enums\ServiceStatus::WaitingSparepart], true))
        <form method="POST" action="{{ route('admin.service-orders.estimates.store', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Susun Estimasi Baru</h3>
            <x-field name="diagnostic_id" type="select" required>@foreach ($order->diagnostics as $d)<option value="{{ $d->id }}">{{ \Illuminate\Support\Str::limit($d->diagnosis, 40) }}</option>@endforeach</x-field>
            <div class="grid grid-cols-2 gap-3"><x-field label="Jasa" name="labor_cost" type="number" min="0" step="1000" required /><x-field label="Komponen" name="parts_cost" type="number" min="0" step="1000" value="0" /></div>
            <button class="btn w-full" type="submit">Kirim Estimasi</button>
        </form>
        @endif

        {{-- Respons offline --}}
        @if ($pendingEstimate)
        <form method="POST" action="{{ route('admin.service-orders.estimates.offline', [$order, $pendingEstimate->id]) }}" class="glass p-5 space-y-3" data-confirm="Catat respons pelanggan ini?">
            @csrf <h3 class="font-semibold">Respons Estimasi Langsung</h3>
            <p class="text-sm text-muted">Total @rp($pendingEstimate->total_estimate). Untuk pelanggan yang menjawab langsung (telepon/tatap muka).</p>
            <x-field name="customer_note" type="textarea" rows="2" placeholder="Bukti/keterangan persetujuan" required />
            <div class="flex gap-2"><button class="btn btn-ok flex-1" name="decision" value="approve" type="submit">Disetujui</button><button class="btn btn-danger flex-1" name="decision" value="reject" type="submit">Ditolak</button></div>
        </form>
        @endif

        {{-- Biaya final --}}
        <form method="POST" action="{{ route('admin.service-orders.final-cost', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Biaya Final</h3>
            <p class="text-sm text-muted">Saat ini: <b class="text-fg">{{ $order->final_cost !== null ? \App\Support\Fmt::rp($order->final_cost) : 'belum ditetapkan' }}</b></p>
            <x-field name="final_cost" type="number" min="0" step="1000" required placeholder="Nominal" />
            <x-field name="reason" placeholder="Alasan perubahan (tercatat di riwayat)" required />
            <button class="btn w-full" type="submit">Tetapkan</button>
        </form>
        @endif

        {{-- Pembayaran --}}
        @include('partials.order-payments', ['payments' => $order->payments])
        @if ($order->final_cost !== null && ! $pay['is_paid_off'])
        <form method="POST" action="{{ route('admin.payments.store', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Catat Pembayaran</h3>
            <x-field label="Nominal diterima" name="amount" type="number" min="1" step="1000" required :value="(int) $pay['balance']" hint="Maks. sisa tagihan. Boleh dicicil." />
            <div class="grid grid-cols-2 gap-3">
                <x-field label="Metode" name="payment_method" type="select"><option value="cash">Tunai</option><option value="transfer">Transfer</option></x-field>
                <x-field label="Status" name="payment_status" type="select"><option value="paid">Diterima (paid)</option><option value="pending">Pending</option></x-field>
            </div>
            <x-field label="Catatan / ref. transfer" name="notes" />
            <button class="btn btn-primary w-full" type="submit"><x-icon name="wallet" class="w-4 h-4" />Simpan Pembayaran</button>
        </form>
        @endif

        {{-- Upload foto --}}
        @if (! $final)
        <form method="POST" action="{{ route('images.store', $order) }}" enctype="multipart/form-data" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Unggah Foto</h3>
            <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            @error('image')<p class="err">{{ $message }}</p>@enderror
            <div class="grid grid-cols-2 gap-3"><x-field name="image_type" type="select">@foreach (\App\Enums\ImageType::cases() as $it)<option value="{{ $it->value }}">{{ $it->label() }}</option>@endforeach</x-field><x-field name="caption" placeholder="Keterangan" /></div>
            <button class="btn w-full" type="submit">Unggah</button>
        </form>
        @endif

        @if ($order->review)<div class="glass p-5"><h3 class="font-semibold mb-1">Ulasan Pelanggan</h3><div class="flex gap-0.5 text-amber-400">@for ($s = 0; $s < $order->review->rating; $s++)<x-icon name="star" class="w-4 h-4" />@endfor</div><p class="text-sm text-muted mt-1">{{ $order->review->comment }}</p></div>@endif
    </div>
</div>
@endsection
