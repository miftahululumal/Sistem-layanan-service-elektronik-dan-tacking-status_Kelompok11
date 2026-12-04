@props(['data' => [], 'center' => null])
@php
    $total = max(1, collect($data)->sum('value'));
    $colors = ['#6366f1', '#22d3ee', '#e879f9', '#34d399', '#fbbf24', '#fb7185', '#60a5fa', '#a78bfa'];
    $r = 56; $c = 2 * M_PI * $r; $offset = 0;
@endphp
<div class="flex flex-wrap items-center gap-6">
    <div class="donut relative" style="width:150px;height:150px">
        <svg viewBox="0 0 150 150" class="w-full h-full -rotate-90">
            <circle cx="75" cy="75" r="{{ $r }}" fill="none" stroke="var(--line)" stroke-width="14" />
            @foreach ($data as $i => $d)
                @php $len = ($d['value'] / $total) * $c; @endphp
                <circle class="seg" cx="75" cy="75" r="{{ $r }}" stroke="{{ $colors[$i % 8] }}" style="--i: {{ $i }}" data-dash="{{ max(0, $len - 3) }} {{ $c }}" stroke-dashoffset="{{ -$offset }}" />
                @php $offset += $len; @endphp
            @endforeach
        </svg>
        <div class="absolute inset-0 grid place-items-center text-center">
            <div><p class="text-2xl font-display font-bold">{{ $center ?? $total }}</p><p class="text-[10px] uppercase tracking-wider text-muted">Total</p></div>
        </div>
    </div>
    <ul class="space-y-1.5 text-sm flex-1 min-w-[140px]">
        @foreach ($data as $i => $d)
            <li class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full" style="background: {{ $colors[$i % 8] }}"></span><span class="truncate">{{ $d['label'] }}</span><span class="ml-auto font-semibold">{{ $d['value'] }}</span></li>
        @endforeach
    </ul>
</div>
