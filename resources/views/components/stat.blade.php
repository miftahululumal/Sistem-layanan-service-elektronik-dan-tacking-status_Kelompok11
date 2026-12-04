@props(['label', 'value', 'icon' => 'grid', 'tint' => '#6366f1', 'prefix' => '', 'suffix' => '', 'hint' => null, 'd' => 0, 'decimals' => 0])
<div {{ $attributes->merge(['class' => 'glass stat reveal tilt']) }} style="--tint: {{ $tint }}; --d: {{ $d }}">
    <div class="flex items-start justify-between gap-3 relative z-10">
        <div>
            <p class="text-xs uppercase tracking-wider text-muted font-semibold">{{ $label }}</p>
            <p class="text-3xl font-display font-bold mt-2" data-count="{{ $value }}" data-decimals="{{ $decimals }}" data-prefix="{{ $prefix }}" data-suffix="{{ $suffix }}">0</p>
            @if ($hint)<p class="text-xs text-muted mt-1">{{ $hint }}</p>@endif
        </div>
        <div class="ico"><x-icon :name="$icon" class="w-5 h-5" /></div>
    </div>
</div>
