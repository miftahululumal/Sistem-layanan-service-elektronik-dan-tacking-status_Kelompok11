@extends('layouts.app')
@section('title', 'Laporan')
@section('heading', 'Laporan')
@section('content')
<x-page-head title="Laporan Operasional" sub="Periode {{ \Illuminate\Support\Carbon::parse($f['from'])->translatedFormat('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($f['to'])->translatedFormat('d M Y') }}">
    <a class="btn" href="{{ route($prefix.'.reports.csv', array_filter($f)) }}"><x-icon name="download" class="w-4 h-4" />CSV</a>
    <button class="btn btn-primary" onclick="window.print()" type="button"><x-icon name="printer" class="w-4 h-4" />Cetak</button>
</x-page-head>
<form method="GET" class="glass p-4 mb-6 grid sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end no-print">
    <x-field label="Dari" name="from" type="date" :value="$f['from']" /><x-field label="Sampai" name="to" type="date" :value="$f['to']" />
    <x-field label="Status" name="status" type="select"><option value="">Semua</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($f['status'] === $s->value)>{{ $s->label() }}</option>@endforeach</x-field>
    <x-field label="Layanan" name="service_type_id" type="select"><option value="">Semua</option>@foreach ($serviceTypes as $t)<option value="{{ $t->id }}" @selected($f['service_type_id'] == $t->id)>{{ $t->name }}</option>@endforeach</x-field>
    <x-field label="Teknisi" name="technician_id" type="select"><option value="">Semua</option>@foreach ($technicians as $t)<option value="{{ $t->id }}" @selected($f['technician_id'] == $t->id)>{{ $t->user->name }}</option>@endforeach</x-field>
    <button class="btn btn-primary" type="submit">Terapkan</button>
</form>
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <x-stat label="Total Order" :value="$summary['total']" icon="ticket" tint="#6366f1" />
    <x-stat label="Selesai" :value="$summary['done']" icon="check" tint="#10b981" :d="1" />
    <x-stat label="Berjalan" :value="$summary['ongoing']" icon="wrench" tint="#22d3ee" :d="2" />
    <x-stat label="Batal / Tolak" :value="$summary['cancelled'] + $summary['rejected']" icon="x" tint="#fb7185" :d="3" />
    <x-stat label="Pendapatan" :value="$summary['revenue']" prefix="Rp " icon="wallet" tint="#f59e0b" :d="4" class="col-span-2 lg:col-span-1" />
</div>
<div class="grid lg:grid-cols-2 gap-6 mb-6">
    <div class="glass p-5 reveal"><h3 class="font-semibold mb-4">Per Jenis Layanan</h3><x-chart-donut :data="$byType->map(fn ($r) => ['label' => $r->name, 'value' => $r->c])->values()->all()" /></div>
    <div class="glass p-5 reveal"><h3 class="font-semibold mb-4">Performa Teknisi</h3>
        @forelse ($techs as $t)<div class="mb-3"><div class="flex justify-between text-sm"><span>{{ $t->name }}</span><span class="text-muted">{{ $t->done }}/{{ $t->total }} selesai</span></div><div class="progress mt-1"><span data-w="{{ $t->total ? round($t->done / $t->total * 100) : 0 }}"></span></div></div>@empty<p class="text-sm text-muted">Belum ada data.</p>@endforelse
    </div>
</div>
<div class="glass overflow-x-auto"><table class="tbl">
    <thead><tr><th>Tiket</th><th>Tanggal</th><th>Pelanggan</th><th>Perangkat</th><th>Layanan</th><th>Status</th><th>Biaya</th></tr></thead>
    <tbody>@forelse ($orders as $o)<tr><td><a class="text-brand2 font-semibold" href="{{ $prefix === 'owner' ? route('owner.orders.show', $o) : route('admin.service-orders.show', $o) }}">{{ $o->ticket_number }}</a></td><td>{{ $o->created_at->format('d/m/Y') }}</td><td>{{ $o->customer->name }}</td><td>{{ $o->device->full_name }}</td><td>{{ $o->serviceType->name }}</td><td><x-status-badge :status="$o->current_status" /></td><td>{{ $o->final_cost !== null ? \App\Support\Fmt::rp($o->final_cost) : '-' }}</td></tr>@empty<tr><td colspan="7" class="text-center text-muted py-8">Tidak ada data pada periode ini.</td></tr>@endforelse</tbody>
</table></div>
<div class="no-print">{{ $orders->links() }}</div>
@endsection
