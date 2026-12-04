<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function record(ServiceOrder $order, User $admin, array $d): Payment
    {
        for ($i = 1; $i <= 5; $i++) {
            try {
                return DB::transaction(fn () => $this->create($order, $admin, $d));
            } catch (UniqueConstraintViolationException $e) {
                if ($i === 5) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Gagal membuat kode pembayaran.');
    }

    private function create(ServiceOrder $order, User $admin, array $d): Payment
    {
        $order = ServiceOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

        if ($order->final_cost === null || bccomp((string) $order->final_cost, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Biaya final belum ditetapkan, pembayaran belum dapat dicatat.']);
        }

        $amount = bcadd((string) $d['amount'], '0', 2);
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih dari 0.']);
        }

        $status = PaymentStatus::from($d['payment_status']);
        if ($status === PaymentStatus::Paid && bccomp($amount, $order->balance(), 2) > 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan (Rp '.number_format((float) $order->balance(), 0, ',', '.').').']);
        }

        $prefix = 'PAY-'.now()->format('Ymd').'-';
        $last = Payment::where('payment_code', 'like', $prefix.'%')->orderByRaw('LENGTH(payment_code) DESC')
            ->orderByDesc('payment_code')->lockForUpdate()->value('payment_code');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        $payment = $order->payments()->create([
            'payment_code' => $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT),
            'amount' => $amount,
            'payment_method' => PaymentMethod::from($d['payment_method']),
            'payment_status' => $status,
            'paid_at' => $status === PaymentStatus::Paid ? ($d['paid_at'] ?? now()) : null,
            'received_by' => $admin->id,
            'notes' => $d['notes'] ?? null,
        ]);

        if ($status === PaymentStatus::Paid) {
            Notifier::to($order->customer->user, 'Pembayaran dicatat',
                "Tiket {$order->ticket_number}: pembayaran Rp ".number_format((float) $amount, 0, ',', '.').' diterima.', 'payment', route('customer.tracking.show', $order));
        }

        return $payment;
    }

    /** Pembayaran pending -> paid/failed (record tetap ada sebagai jejak audit). */
    public function resolvePending(Payment $payment, PaymentStatus $to, User $admin): Payment
    {
        return DB::transaction(function () use ($payment, $to, $admin) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = ServiceOrder::whereKey($payment->service_order_id)->lockForUpdate()->firstOrFail();

            if ($payment->payment_status !== PaymentStatus::Pending || $to === PaymentStatus::Pending) {
                throw ValidationException::withMessages(['payment' => 'Hanya pembayaran pending yang dapat diselesaikan.']);
            }
            if ($to === PaymentStatus::Paid && bccomp((string) $payment->amount, $order->balance(), 2) > 0) {
                throw ValidationException::withMessages(['payment' => 'Nominal melebihi sisa tagihan.']);
            }

            $payment->update([
                'payment_status' => $to,
                'paid_at' => $to === PaymentStatus::Paid ? now() : null,
                'received_by' => $admin->id,
            ]);

            return $payment;
        });
    }

    /** Kode pembayaran berikutnya (PAY-YYYYMMDD-001). Wajib dipanggil di dalam DB::transaction(). */
    public function nextCode(): string
    {
        $prefix = 'PAY-'.now()->format('Ymd').'-';
        $last = Payment::where('payment_code', 'like', $prefix.'%')->orderByRaw('LENGTH(payment_code) DESC')
            ->orderByDesc('payment_code')->lockForUpdate()->value('payment_code');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    public function summary(ServiceOrder $order): array
    {
        $final = (string) ($order->final_cost ?? '0');
        $paid = $order->totalPaid();
        $balance = bcsub($final, $paid, 2);

        return [
            'final' => $final,
            'paid' => $paid,
            'balance' => bccomp($balance, '0', 2) < 0 ? '0.00' : $balance,
            'is_paid_off' => $order->isPaidOff(),
            'percent' => bccomp($final, '0', 2) > 0 ? min(100, (int) round(((float) $paid / (float) $final) * 100)) : 0,
        ];
    }
}
