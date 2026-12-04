<div class="glass p-5">
    <h3 class="font-semibold mb-4 flex items-center gap-2"><x-icon name="clock" class="w-5 h-5 text-brand2" />Riwayat Status</h3>
    <div class="timeline">
        @foreach ($order->histories->reverse() as $h)
            <div class="ev">
                <div class="flex flex-wrap items-center gap-2"><x-status-badge :status="$h->new_status" /><span class="text-xs text-muted">{{ $h->created_at->translatedFormat('d M Y H:i') }} · {{ $h->updatedBy?->role->label() ?? 'Sistem' }}</span></div>
                @if ($h->description)<p class="text-sm mt-1.5 text-muted">{{ $h->description }}</p>@endif
            </div>
        @endforeach
    </div>
</div>
