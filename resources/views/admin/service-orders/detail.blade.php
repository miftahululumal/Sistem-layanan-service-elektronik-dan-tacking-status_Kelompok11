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

        {{-- Penugasan teknisi: form hanya muncul SEBELUM ada teknisi. Sesudahnya tampil kartu teknisi + tombol "Ganti Teknisi". --}}
        @php
            $activeAssign = $order->assignments->firstWhere('assignment_status', \App\Enums\AssignmentStatus::Active);
            $canAssign = $order->current_status !== \App\Enums\ServiceStatus::PendingConfirmation && ! in_array($order->current_status, [\App\Enums\ServiceStatus::Completed, \App\Enums\ServiceStatus::ReadyForPickup], true);
        @endphp
        @if ($canAssign && ! $activeAssign)
        <form method="POST" action="{{ route('admin.service-orders.assign', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Penugasan Teknisi</h3>
            <p class="text-sm text-muted">Pilih teknisi yang akan menangani order ini.</p>
            <x-field name="technician_id" type="select" required><option value="">- pilih teknisi -</option>@foreach ($technicians as $t)<option value="{{ $t->id }}">{{ $t->user->name }} ({{ $t->availability }})</option>@endforeach</x-field>
            <x-field name="notes" placeholder="Catatan penugasan (opsional)" />
            <button class="btn w-full" type="submit">Tugaskan</button>
        </form>
        @elseif ($activeAssign)
        <div class="glass p-5 space-y-3">
            <h3 class="font-semibold flex items-center gap-2"><x-icon name="wrench" class="w-5 h-5 text-brand2" />Teknisi yang Menangani</h3>
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-gradient-brand text-white grid place-items-center font-bold">{{ strtoupper(mb_substr($activeAssign->technician->user->name, 0, 1)) }}</span>
                <div><p class="font-semibold">{{ $activeAssign->technician->user->name }}</p><p class="text-xs text-muted">Ditugaskan {{ $activeAssign->assigned_at->translatedFormat('d M Y H:i') }}</p></div>
            </div>
            @if ($canAssign)
                <button type="button" class="btn btn-sm" data-toggle="#change-tech"><x-icon name="edit" class="w-3.5 h-3.5" />Ganti Teknisi</button>
                <form id="change-tech" class="{{ ($errors->has('notes') || $errors->has('technician_id')) ? '' : 'hidden' }} space-y-3 border-t border-line pt-3" method="POST" action="{{ route('admin.service-orders.assign', $order) }}" data-confirm="Ganti teknisi? Diagnosis dan estimasi tetap berlaku, teknisi baru melanjutkan progres.">
                    @csrf
                    <x-field label="Teknisi pengganti" name="technician_id" type="select" required><option value="">- pilih teknisi -</option>@foreach ($technicians->where('id', '!=', $activeAssign->technician_id) as $t)<option value="{{ $t->id }}">{{ $t->user->name }} ({{ $t->availability }})</option>@endforeach</x-field>
                    <x-field label="Alasan penggantian" name="notes" required placeholder="Mis. teknisi berhalangan hadir" />
                    <p class="text-xs text-muted">Diagnosis, estimasi, dan progres tidak diulang. Pelanggan akan melihat catatan pergantian teknisi di tracking.</p>
                    <button class="btn btn-primary w-full" type="submit">Ganti Teknisi</button>
                </form>
            @endif
            @if ($order->assignments->count() > 1)
                <div class="border-t border-line pt-3">
                    <p class="text-xs uppercase tracking-wider text-muted font-semibold mb-2">Riwayat penugasan</p>
                    <ul class="text-sm space-y-1.5">
                        @foreach ($order->assignments as $a)
                            <li>{{ $a->technician->user->name }} <span class="text-muted">· {{ $a->assignment_status->label() }} · {{ $a->assigned_at->translatedFormat('d M Y H:i') }}@if ($a->notes) · {{ $a->notes }}@endif</span></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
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
        @endif

        {{-- Pembayaran --}}
        @include('partials.order-payments', ['payments' => $order->payments])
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
