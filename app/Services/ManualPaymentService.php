<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Notifier;
use App\Support\SafeImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran oleh pelanggan, SELALU diverifikasi admin:
 *  - bank / e-wallet / QRIS : unggah bukti -> "Menunggu Verifikasi" -> admin Terima / Tolak
 *  - bayar di toko (tunai)  : pelanggan menekan konfirmasi -> "Menunggu Verifikasi" -> admin Terima setelah uang diterima di kasir
 */
class ManualPaymentService
{
    public const MAX_PENDING = 3;

    public function __construct(private PaymentService $payments)
    {
    }

    // ------------------------------------------------------------------ pelanggan mengirim

    public function submit(ServiceOrder $order, User $user, array $d, ?UploadedFile $proof = null): Payment
    {
        $channel = PaymentChannel::active()->find($d['payment_channel_id']);
        if (! $channel) {
            throw ValidationException::withMessages(['payment_channel_id' => 'Metode pembayaran tidak tersedia.']);
        }
        $isCash = ! $channel->type->requiresProof();

        $path = null;
        $hash = null;
        if (! $isCash) {
            if (! $proof) {
                throw ValidationException::withMessages(['proof' => 'Bukti pembayaran wajib diunggah.']);
            }
            // satu file bukti tidak boleh dipakai dua kali (mis. screenshot lama dikirim ulang)
            $hash = hash_file('sha256', $proof->getRealPath());
            if (Payment::where('proof_hash', $hash)->exists()) {
                throw ValidationException::withMessages(['proof' => 'Bukti ini sudah pernah dikirim. Gunakan bukti transaksi yang baru.']);
            }
            $path = SafeImage::store($proof, 'payment-proofs/'.$order->id, 'jpg', 'proof');
        }

        try {
            $payment = null;
            for ($i = 1; $i <= 5 && ! $payment; $i++) {
                try {
                    $payment = DB::transaction(fn () => $this->createPending($order, $channel, $d, $path, $hash, $isCash));
                } catch (UniqueConstraintViolationException $e) {
                    if ($i === 5) {
                        throw $e;
                    }
                }
            }
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);       // jangan menyisakan file yatim
            }
            throw $e;
        }

        $ticket = $order->ticket_number;
        $nominal = 'Rp '.number_format((float) $payment->amount, 0, ',', '.');
        Notifier::toAdmins(
            $isCash ? 'Konfirmasi bayar di toko' : 'Bukti pembayaran baru',
            $isCash
                ? "Tiket {$ticket}: pelanggan mengonfirmasi sudah membayar tunai {$nominal} di toko. Cek kasir lalu setujui."
                : "Tiket {$ticket}: {$nominal} menunggu verifikasi.",
            'payment',
            route('admin.payments.show', $payment)
        );

        return $payment;
    }

    private function createPending(ServiceOrder $order, PaymentChannel $channel, array $d, ?string $path, ?string $hash, bool $isCash): Payment
    {
        $o = ServiceOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

        if ($o->current_status->isFinal()) {
            throw ValidationException::withMessages(['amount' => 'Order ini sudah ditutup.']);
        }
        if ($o->final_cost === null) {
            throw ValidationException::withMessages(['amount' => 'Biaya final belum ditetapkan oleh teknisi.']);
        }

        // semua pengajuan yang masih menunggu verifikasi (bukti maupun konfirmasi tunai)
        $pending = $o->payments()->where('payment_status', PaymentStatus::Pending->value);
        if ((clone $pending)->count() >= self::MAX_PENDING) {
            throw ValidationException::withMessages(['amount' => 'Masih ada '.self::MAX_PENDING.' pembayaran yang menunggu verifikasi. Mohon tunggu admin memeriksanya.']);
        }

        // sisa yang boleh diajukan = biaya final - yang sudah diterima - yang sedang menunggu
        $room = bcsub($o->balance(), (string) ((clone $pending)->sum('amount') ?: '0'), 2);
        if (bccomp($room, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran untuk seluruh sisa tagihan sudah dikirim dan sedang diverifikasi.']);
        }

        if ($isCash) {
            $amount = $room;                       // bayar di toko = melunasi seluruh sisa
        } else {
            $amount = bcadd((string) ($d['amount'] ?? '0'), '0', 2);
            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
            }
            if (bccomp($amount, $room, 2) > 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan (maks. Rp '.number_format((float) $room, 0, ',', '.').').']);
            }
        }

        return $o->payments()->create([
            'payment_code' => $this->payments->nextCode(),
            'amount' => $amount,
            'payment_method' => $isCash ? PaymentMethod::Cash : PaymentMethod::Transfer,
            'payment_channel_id' => $channel->id,
            'payment_status' => PaymentStatus::Pending,
            'proof_path' => $path,
            'proof_hash' => $hash,
            'sender_name' => $isCash ? null : ($d['sender_name'] ?? null),
            'transfer_at' => ! empty($d['transfer_at']) ? $d['transfer_at'] : null,
            'notes' => $d['note'] ?? null,
        ]);
    }

    // ------------------------------------------------------------------ admin memeriksa

    /** $receivedAmount: nominal yang benar-benar masuk (boleh beda dari yang diajukan). */
    public function approve(Payment $payment, User $admin, ?string $receivedAmount = null): Payment
    {
        $p = DB::transaction(function () use ($payment, $admin, $receivedAmount) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = ServiceOrder::whereKey($p->service_order_id)->lockForUpdate()->firstOrFail();

            if ($p->payment_status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
            }

            $submitted = bcadd((string) $p->amount, '0', 2);
            $amount = ($receivedAmount !== null && $receivedAmount !== '') ? bcadd($receivedAmount, '0', 2) : $submitted;

            if (bccomp($amount, '0', 2) <= 0) {
                throw ValidationException::withMessages(['received_amount' => 'Nominal harus lebih dari 0.']);
            }
            if (bccomp($amount, $order->balance(), 2) > 0) {
                throw ValidationException::withMessages(['received_amount' => 'Nominal melebihi sisa tagihan (Rp '.number_format((float) $order->balance(), 0, ',', '.').').']);
            }

            $notes = $p->notes;
            if (bccomp($amount, $submitted, 2) !== 0) {
                $notes = trim(($notes ?? '').' | Diajukan Rp '.number_format((float) $submitted, 0, ',', '.').', diterima Rp '.number_format((float) $amount, 0, ',', '.'));
            }

            $p->forceFill([
                'amount' => $amount,
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'received_by' => $admin->id,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'reject_reason' => null,
                'notes' => $notes,
            ])->save();

            return $p;
        });

        $order = $p->serviceOrder()->with('customer.user')->first();
        Notifier::to($order->customer->user, 'Pembayaran diterima',
            "Tiket {$order->ticket_number}: pembayaran Rp ".number_format((float) $p->amount, 0, ',', '.').' sudah dikonfirmasi admin. Terima kasih!', 'payment', route('customer.tracking.show', $order));

        return $p;
    }

    public function reject(Payment $payment, User $admin, string $reason): Payment
    {
        $p = DB::transaction(function () use ($payment, $admin, $reason) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($p->payment_status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini sudah diproses.']);
            }

            $p->forceFill([
                'payment_status' => PaymentStatus::Failed,
                'reject_reason' => $reason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ])->save();

            return $p;
        });

        $order = $p->serviceOrder()->with('customer.user')->first();
        Notifier::to($order->customer->user, 'Pembayaran ditolak',
            "Tiket {$order->ticket_number}: {$reason} Silakan kirim ulang yang benar.", 'payment', route('customer.tracking.show', $order));

        return $p;
    }
}
