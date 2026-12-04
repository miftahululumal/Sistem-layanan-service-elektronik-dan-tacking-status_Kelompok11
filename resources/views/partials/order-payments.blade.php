<div class="glass p-5">
    <h3 class="font-semibold mb-4 flex items-center gap-2"><x-icon name="wallet" class="w-5 h-5 text-brand2" />Pembayaran</h3>
    <div class="grid grid-cols-2 gap-3 text-center">
        <div><p class="text-xs text-muted">Biaya Final</p><p class="font-bold">{{ $order->final_cost !== null ? \App\Support\Fmt::rp($pay['final']) : '-' }}</p></div>
        <div><p class="text-xs text-muted">Diterima</p><p class="font-bold text-emerald-400">@rp($pay['paid'])</p></div>
    </div>
    <div class="progress mt-4"><span data-w="{{ $pay['percent'] }}"></span></div>
    <p class="text-xs text-muted mt-1.5 text-right">{{ $pay['is_paid_off'] ? 'LUNAS' : $pay['percent'].'% terbayar' }}</p>
    @isset($payments)
        <div class="mt-3 space-y-2">
            @forelse ($payments as $p)
                <div class="flex items-center justify-between text-sm rounded-xl border border-line px-3 py-2">
                    <div><p class="font-medium">{{ $p->payment_code }}</p><p class="text-xs text-muted">{{ $p->payment_method->label() }} · {{ ($p->paid_at ?? $p->created_at)->translatedFormat('d M Y H:i') }}</p></div>
                    <div class="text-right"><p class="font-semibold">@rp($p->amount)</p><span class="badge badge-{{ ['paid' => 'emerald', 'pending' => 'amber', 'failed' => 'rose'][$p->payment_status->value] }}">{{ $p->payment_status->label() }}</span></div>
                </div>
            @empty
                <p class="text-sm text-muted">Belum ada pembayaran tercatat.</p>
            @endforelse
        </div>
    @endisset
</div>
