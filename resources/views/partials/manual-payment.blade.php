@php
    $channels = \App\Models\PaymentChannel::active()->orderBy('sort_order')->orderBy('id')->get();
    $proofs = $order->payments()->with('channel')->latest('id')->limit(6)->get();
    $pendingQ = $order->payments()->where('payment_status', 'pending');
    $pendingSum = (string) ((clone $pendingQ)->sum('amount') ?: '0');
    $pendingCount = (clone $pendingQ)->count();
    $room = bcsub((string) $pay['balance'], $pendingSum, 2);
    $canPay = $order->final_cost !== null && ! $pay['is_paid_off'] && ! $order->current_status->isFinal();
    $canSubmit = $canPay && bccomp($room, '0', 2) > 0 && $pendingCount < \App\Services\ManualPaymentService::MAX_PENDING;
    $defaultAmount = (int) ceil((float) $room);
@endphp
<div class="pm-wrap reveal" id="bayar">
    <div class="pm-head">
        <span class="pm-ico"><x-icon name="wallet" class="w-6 h-6" /></span>
        <div><h3 class="pm-title">Pembayaran</h3><p class="pm-sub">Transfer bank · E-Wallet · QRIS · Bayar di toko</p></div>
    </div>

    @if (session('proof_sent'))
        <div class="pm-success">
            <svg viewBox="0 0 64 64"><circle cx="32" cy="32" r="28"/><path d="M20 33 L29 42 L45 24"/></svg>
            <div><strong>{{ session('proof_cash') ? 'Konfirmasi pembayaran terkirim!' : 'Bukti pembayaran terkirim!' }}</strong><small>Admin akan memeriksa dan mengonfirmasi. Anda akan mendapat notifikasi.</small></div>
        </div>
    @endif

    @if ($pay['is_paid_off'])
        <div class="pm-done">
            <svg viewBox="0 0 64 64"><circle cx="32" cy="32" r="28"/><path d="M20 33 L29 42 L45 24"/></svg>
            <div><strong>Pembayaran Lunas</strong><small>Terima kasih! Tagihan service ini sudah selesai dibayar.</small></div>
        </div>
    @elseif (! $canPay)
        <p class="pm-note">Pembayaran dapat dilakukan setelah biaya final ditetapkan.</p>
    @else
        <div class="pm-amount">
            <div><small>Sisa tagihan</small><strong data-count="{{ (int) ceil((float) $pay['balance']) }}" data-prefix="Rp ">0</strong></div>
            @if ($pendingCount > 0)<em class="pm-wait"><i></i> @rp($pendingSum) menunggu verifikasi</em>@endif
        </div>

        @if ($channels->isEmpty())
            <p class="pm-note">Metode pembayaran belum diatur oleh toko. Silakan hubungi admin atau bayar langsung di toko.</p>
        @elseif ($canSubmit)
            <form method="POST" action="{{ route('customer.payments.proof', $order) }}" enctype="multipart/form-data" class="pm-form">
                @csrf
                @if (! empty($returnTo))<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif
                <ol class="pm-steps"><li class="active"><b>1</b>Pilih metode</li><li><b>2</b>Bayar</li><li><b>3</b>Kirim bukti</li></ol>

                <p class="pm-label">Pilih cara pembayaran</p>
                <div class="pm-grid">
                    @foreach ($channels as $ch)
                        <label class="pm-opt" data-type="{{ $ch->type->value }}" data-proof="{{ $ch->type->requiresProof() ? 1 : 0 }}">
                            <input type="radio" name="payment_channel_id" value="{{ $ch->id }}" required @checked((string) old('payment_channel_id') === (string) $ch->id)>
                            <span class="pm-card">
                                <span class="pm-cico"><x-icon :name="$ch->type->icon()" class="w-5 h-5" /></span>
                                <b>{{ $ch->name }}</b><small>{{ $ch->type->label() }}</small>
                                <span class="pm-tick"><x-icon name="check" class="w-3.5 h-3.5" /></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('payment_channel_id')<p class="err">{{ $message }}</p>@enderror

                @foreach ($channels as $ch)
                    <div class="pm-detail" data-for="{{ $ch->id }}">
                        @if ($ch->type->needsAccount())
                            <div class="pm-acc">
                                <div><small>{{ $ch->type->label() }} {{ $ch->name }}</small><p class="pm-num">{{ $ch->account_number }}</p><small>a.n. <b>{{ $ch->account_name }}</b></small></div>
                                <button type="button" class="pm-copy" data-copy="{{ preg_replace('/\D/', '', (string) $ch->account_number) }}">Salin</button>
                            </div>
                        @elseif ($ch->type === \App\Enums\PaymentChannelType::Qris)
                            @if ($ch->qris_payload)
                                <div class="pm-qr"><div class="pm-qr-dyn" data-qris="{{ $ch->qris_payload }}" data-amount="{{ $defaultAmount }}" role="img" aria-label="QRIS {{ $ch->name }} dengan nominal otomatis"></div><span class="scan"></span></div>
                                <p class="pm-hint" style="text-align:center">Scan dengan aplikasi bank atau e-wallet apa pun. Nominal <b data-qris-amount>@rp($defaultAmount)</b> terisi otomatis.</p>
                            @else
                                <div class="pm-qr"><img src="{{ route('files.channel-qr', $ch) }}" alt="QRIS {{ $ch->name }}" loading="lazy"><span class="scan"></span></div>
                            @endif
                            @if ($ch->account_name)<p class="pm-hint" style="text-align:center">a.n. <b>{{ $ch->account_name }}</b></p>@endif
                        @endif
                        @if ($ch->instructions)<p class="pm-ins">{{ $ch->instructions }}</p>@endif
                        @if ($ch->type->requiresProof())
                            <p class="pm-hint">Bayar sesuai tagihan <b>@rp($defaultAmount)</b>, lalu <b>screenshot bukti pembayaran</b> dan unggah di bawah ini.</p>
                        @else
                            <p class="pm-hint">Bayar tunai ke kasir sebesar <b>@rp($defaultAmount)</b>. Setelah membayar, tekan tombol <b>Saya Sudah Bayar di Toko</b> di bawah agar admin dapat memeriksa dan menyetujuinya.</p>
                        @endif
                    </div>
                @endforeach

                <div class="pm-fields">
                    <p class="pm-label" style="margin-top:1.2rem">Kirim bukti pembayaran</p>
                    <div class="pm-cols two">
                        <x-field label="Nominal yang dibayar (Rp)" name="amount" type="number" min="1" max="{{ $defaultAmount }}" step="1" :value="$defaultAmount" required />
                        <x-field label="Nama pemilik rekening / akun pengirim" name="sender_name" required placeholder="Sesuai yang tertera di bukti" />
                    </div>
                    <div class="pm-cols two" style="margin-top:.9rem">
                        <x-field label="Waktu pembayaran" name="transfer_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" max="{{ now()->format('Y-m-d\TH:i') }}" />
                        <x-field label="Catatan (opsional)" name="note" placeholder="Mis. transfer dari rekening istri" />
                    </div>
                    <div style="margin-top:.9rem">
                        <label class="label">Screenshot bukti pembayaran <span class="text-rose-400">*</span></label>
                        <div class="pm-drop">
                            <input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required>
                            <div class="ui"><x-icon name="camera" /><b>Tarik &amp; lepas screenshot, atau klik untuk memilih</b>JPG / PNG / WEBP · maks. 4 MB</div>
                            <img alt="Pratinjau bukti">
                        </div>
                        <p class="pm-fname"></p>
                        @error('proof')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <button class="pm-submit" type="submit"><x-icon name="shield" class="w-5 h-5" /><span>Kirim Bukti Pembayaran</span></button>
                    <p class="pm-secure"><x-icon name="lock" />Bukti hanya dapat dilihat oleh Anda dan admin toko. Bukti palsu atau yang sudah pernah dipakai akan ditolak.</p>
                </div>

                <div class="pm-cash">
                    <p class="pm-label" style="margin-top:1.2rem">Konfirmasi pembayaran di toko</p>
                    <div class="pm-amount" style="margin-bottom:.8rem"><div><small>Nominal yang dibayar di kasir</small><strong>@rp($defaultAmount)</strong></div></div>
                    <label class="label" for="cash-note">Catatan (opsional)</label>
                    <input class="input" id="cash-note" type="text" name="note" maxlength="255" placeholder="Mis. dibayar ke kasir atas nama ...">
                    <button class="pm-submit" type="submit"><x-icon name="check" class="w-5 h-5" /><span>Saya Sudah Bayar di Toko</span></button>
                    <p class="pm-secure"><x-icon name="shield" />Admin akan memeriksa di kasir lalu menyetujuinya. Jika Anda belum membayar, mohon jangan tekan tombol ini.</p>
                </div>
            </form>
        @else
            <p class="pm-note">Pembayaran Anda sedang diperiksa admin. Mohon tunggu konfirmasi sebelum mengirim yang baru.</p>
        @endif
    @endif

    @if ($proofs->isNotEmpty())
        <div class="pm-hist">
            <p class="pm-label" style="margin:.4rem 0 0">Riwayat pembayaran</p>
            @foreach ($proofs as $p)
                <div class="pm-item is-{{ $p->payment_status->value }}" style="animation-delay: {{ $loop->index * 70 }}ms">
                    <div class="top">
                        <div><b>{{ $p->payment_code }}</b> · @rp($p->amount)<small>{{ $p->channel?->name ?? $p->payment_method->label() }} · {{ $p->created_at->translatedFormat('d M Y H:i') }}</small></div>
                        <span class="badge badge-{{ $p->payment_status->color() }}">{{ $p->payment_status->label() }}</span>
                    </div>
                    @if ($p->payment_status === \App\Enums\PaymentStatus::Failed && $p->reject_reason)
                        <div class="pm-reject"><b>Alasan ditolak:</b> {{ $p->reject_reason }}</div>
                    @endif
                    @if ($p->hasProof())<small style="margin-top:.35rem"><a class="pm-link" href="{{ route('files.payment-proof', $p->id) }}" target="_blank" rel="noopener noreferrer">Lihat bukti</a></small>@endif
                </div>
            @endforeach
        </div>
    @endif
</div>