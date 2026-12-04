<div class="glass p-5">
    <h3 class="font-semibold mb-4 flex items-center gap-2"><x-icon name="clipboard" class="w-5 h-5 text-brand2" />Diagnosis &amp; Estimasi</h3>
    @php $assigns = $order->assignments->sortBy('assigned_at')->values(); @endphp
    @if ($assigns->count() > 1)
        <div class="rounded-2xl p-4 mb-3" style="border:1px solid rgba(251,191,36,.45);background:rgba(251,191,36,.08)">
            <p class="font-semibold text-sm flex items-center gap-2"><x-icon name="users" class="w-4 h-4 text-amber-400" />Perubahan teknisi</p>
            @foreach ($assigns->slice(1) as $a)
                <p class="text-sm mt-1">{{ $assigns[$loop->index]->technician->user->name }} &rarr; <b>{{ $a->technician->user->name }}</b> <span class="text-muted">({{ $a->assigned_at->translatedFormat('d M Y H:i') }})</span></p>
            @endforeach
            <p class="text-xs text-muted mt-2">Diagnosis dan estimasi tetap berlaku; progres dilanjutkan oleh teknisi yang baru.</p>
        </div>
    @endif
    @forelse ($order->diagnostics as $d)
        <div class="rounded-2xl border border-line p-4 mb-3">
            <div class="flex flex-wrap justify-between gap-2 text-xs text-muted"><span>{{ $d->diagnosed_at->translatedFormat('d M Y H:i') }}@if ($d->technician?->user) · oleh {{ $d->technician->user->name }}@endif</span>@if ($d->damage_level)<span class="badge badge-orange">Kerusakan {{ $d->damage_level }}</span>@endif</div>
            <p class="mt-2 whitespace-pre-line">{{ $d->diagnosis }}</p>
            @if ($d->recommended_action)<p class="text-sm text-muted mt-2"><b>Saran:</b> {{ $d->recommended_action }}</p>@endif
        </div>
    @empty
        <p class="text-sm text-muted">Belum ada diagnosis.</p>
    @endforelse
    @foreach ($order->estimates as $e)
        <div class="rounded-2xl border border-line p-4 mb-2 flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm"><p class="text-muted text-xs">Estimasi #{{ $order->estimates->count() - $loop->index }} · {{ $e->created_at->translatedFormat('d M Y') }}</p>
                <p>Jasa @rp($e->labor_cost) + Komponen @rp($e->parts_cost)</p>
                @if ($e->customer_note)<p class="text-xs text-muted">Catatan: {{ $e->customer_note }}</p>@endif</div>
            <div class="text-right"><p class="font-display font-bold text-lg">@rp($e->total_estimate)</p>
                <span class="badge badge-{{ ['pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'rose'][$e->approval_status->value] }}">{{ $e->approval_status->label() }}</span></div>
        </div>
    @endforeach
</div>
