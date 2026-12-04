<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitPaymentProofRequest;
use App\Services\ManualPaymentService;

class PaymentProofController extends Controller
{
    public function store(SubmitPaymentProofRequest $request, string $ticket, ManualPaymentService $svc)
    {
        $order = TrackingController::owned($request, $ticket);      // tiket milik orang lain => 404
        $payment = $svc->submit($order, $request->user(), $request->validated(), $request->file('proof'));
        $cash = $payment->payment_method === PaymentMethod::Cash;

        // dikirim dari halaman Tagihan => tetap di Tagihan (hanya nilai 'bills' yang diterima, bukan alamat bebas)
        $target = $request->input('return_to') === 'bills' ? route('customer.bills.show', $order) : route('customer.tracking.show', $order);

        return redirect($target)
            ->with('status', $cash ? 'Konfirmasi pembayaran di toko terkirim. Admin akan memeriksanya.' : 'Bukti pembayaran terkirim. Admin akan memeriksanya.')
            ->with('proof_sent', true)
            ->with('proof_cash', $cash);
    }
}
