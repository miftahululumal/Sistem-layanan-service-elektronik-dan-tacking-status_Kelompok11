<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\PaymentChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** File bukti & QR disimpan di disk privat dan hanya dilayani lewat sini setelah otorisasi. */
class PaymentFileController extends Controller
{
    public function proof(Request $request, Payment $payment): Response
    {
        $u = $request->user();
        $payment->loadMissing('serviceOrder.customer');

        $allowed = in_array($u->role, [Role::Admin, Role::Owner], true)
            || ($u->role === Role::Customer && $payment->serviceOrder->customer?->user_id === $u->id);

        // 404 (bukan 403) agar keberadaan file milik orang lain tidak terbongkar
        abort_unless($allowed && $payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return $this->file($payment->proof_path);
    }

    public function channelQr(Request $request, PaymentChannel $channel): Response
    {
        abort_unless(
            $channel->qr_path && ($channel->is_active || $request->user()->role === Role::Admin) && Storage::disk('local')->exists($channel->qr_path),
            404
        );

        return $this->file($channel->qr_path);
    }

    private function file(string $path): Response
    {
        return Storage::disk('local')->response($path, null, [
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }
}
