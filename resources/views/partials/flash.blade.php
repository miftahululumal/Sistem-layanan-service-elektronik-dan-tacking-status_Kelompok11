<div class="toast-wrap" role="status" aria-live="polite">
    @if (session('status'))
        <div class="toast glass"><x-icon name="check" class="w-5 h-5 text-emerald-400 shrink-0" /><span>{{ session('status') }}</span></div>
    @endif
    @if ($errors->any() && ! $errors->hasBag('updatePassword'))
        <div class="toast glass"><x-icon name="alert" class="w-5 h-5 text-rose-400 shrink-0" />
            <div><p class="font-semibold">Periksa kembali isian Anda</p><ul class="text-xs text-muted mt-1 list-disc pl-4">@foreach (collect($errors->all())->take(4) as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        </div>
    @endif
</div>
