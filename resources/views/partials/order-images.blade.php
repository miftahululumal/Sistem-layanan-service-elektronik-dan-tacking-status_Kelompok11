@if ($order->images->isNotEmpty())
<div class="glass p-5">
    <h3 class="font-semibold mb-4 flex items-center gap-2"><x-icon name="camera" class="w-5 h-5 text-brand2" />Foto</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
        @foreach ($order->images as $img)
            <a href="{{ route('images.show', $img->id) }}" target="_blank" rel="noopener noreferrer" class="block">
                <img class="img-thumb" loading="lazy" src="{{ route('images.show', $img->id) }}" alt="{{ $img->caption ?: $img->image_type->label() }}">
                <p class="text-xs text-muted mt-1.5"><span class="badge badge-slate">{{ $img->image_type->label() }}</span> {{ $img->caption }}</p>
            </a>
        @endforeach
    </div>
</div>
@endif
