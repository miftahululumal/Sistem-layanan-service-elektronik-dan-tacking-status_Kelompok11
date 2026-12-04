@props(['title', 'sub' => null])
<div class="flex flex-wrap items-end justify-between gap-4 mb-6 fade-up">
    <div>
        <h1 class="text-2xl md:text-3xl font-bold">{{ $title }}</h1>
        @if ($sub)<p class="text-muted text-sm mt-1">{{ $sub }}</p>@endif
    </div>
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
</div>
