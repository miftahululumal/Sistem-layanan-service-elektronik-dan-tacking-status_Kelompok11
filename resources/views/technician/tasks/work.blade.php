@extends('layouts.app')
@section('title', $order->ticket_number)
@section('heading', 'Detail Tugas')
@section('content')
<x-page-head :title="$order->ticket_number" :sub="$order->device->full_name"><x-status-badge :status="$order->current_status" /></x-page-head>
<div class="progress mb-6"><span data-w="{{ $order->current_status->progress() }}"></span></div>
@if (! $canWork)<div class="badge badge-amber mb-4">Mode lihat saja — order ini tidak sedang aktif ditugaskan kepada Anda / sudah final.</div>@endif
<div class="grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">
        @include('partials.order-summary')
        @include('partials.order-diagnostics')
        @include('partials.order-payments')
        @include('partials.order-images')
        @include('partials.order-timeline')
    </div>
    @if ($canWork)
    <div class="space-y-6">
        @if ($nextStatuses->isNotEmpty())
        <form method="POST" action="{{ route('technician.progress.update', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Update Progres</h3>
            <x-field name="status" type="select" required>@foreach ($nextStatuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</x-field>
            <x-field name="note" type="textarea" rows="2" placeholder="Catatan progres (terlihat pelanggan)" />
            <button class="btn btn-primary w-full" type="submit">Simpan Progres</button>
        </form>
        @endif
        @if (in_array($order->current_status, [\App\Enums\ServiceStatus::Inspecting, \App\Enums\ServiceStatus::Repairing, \App\Enums\ServiceStatus::WaitingSparepart], true))
        {{-- Diagnosis hanya diisi SEKALI; setelah tersimpan, form ini hilang --}}
        @if ($order->diagnostics->isEmpty())
        <form method="POST" action="{{ route('technician.diagnostics.store', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Diagnosis</h3>
            <x-field name="diagnosis" type="textarea" rows="3" required placeholder="Hasil pemeriksaan" />
            <x-field name="damage_level" type="select"><option value="">Tingkat kerusakan</option><option value="ringan">Ringan</option><option value="sedang">Sedang</option><option value="berat">Berat</option></x-field>
            <x-field name="recommended_action" type="textarea" rows="2" placeholder="Tindakan yang disarankan" />
            <p class="text-xs text-muted">Diagnosis hanya dapat diisi satu kali.</p>
            <button class="btn w-full" type="submit">Simpan Diagnosis</button>
        </form>
        @else
        <form method="POST" action="{{ route('technician.estimates.store', $order) }}" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Estimasi Biaya</h3>
            <x-field name="diagnostic_id" type="select" required>@foreach ($order->diagnostics as $d)<option value="{{ $d->id }}">{{ \Illuminate\Support\Str::limit($d->diagnosis, 40) }}</option>@endforeach</x-field>
            <div class="grid grid-cols-2 gap-3"><x-field label="Jasa" name="labor_cost" type="number" min="0" step="1000" required /><x-field label="Komponen" name="parts_cost" type="number" min="0" step="1000" value="0" /></div>
            <p class="text-xs text-muted">Total biaya ditentukan oleh teknisi. Sistem menghitungnya otomatis lalu mengirimnya ke pelanggan.</p>
            <button class="btn btn-primary w-full" type="submit">Kirim Estimasi</button>
        </form>
        @endif
        @endif
        <form method="POST" action="{{ route('images.store', $order) }}" enctype="multipart/form-data" class="glass p-5 space-y-3">
            @csrf <h3 class="font-semibold">Unggah Foto</h3>
            <input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            @error('image')<p class="err">{{ $message }}</p>@enderror
            <div class="grid grid-cols-2 gap-3"><x-field name="image_type" type="select">@foreach (\App\Enums\ImageType::cases() as $it)<option value="{{ $it->value }}">{{ $it->label() }}</option>@endforeach</x-field><x-field name="caption" placeholder="Keterangan" /></div>
            <button class="btn w-full" type="submit">Unggah</button>
        </form>
    </div>
    @endif
</div>
@endsection
