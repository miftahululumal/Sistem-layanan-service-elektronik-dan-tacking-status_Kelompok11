<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ManualPaymentService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = PaymentStatus::tryFrom((string) $request->query('status'));

        return view('admin.payments.manage', [
            'payments' => Payment::with(['serviceOrder.customer', 'channel'])
                ->when($status, fn ($q) => $q->where('payment_status', $status->value))
                ->when($request->query('q'), function ($q, $t) {
                    $like = '%'.addcslashes($t, '%_\\').'%';
                    $q->where(fn ($w) => $w->where('payment_code', 'like', $like)->orWhere('sender_name', 'like', $like)
                        ->orWhereHas('serviceOrder', fn ($o) => $o->where('ticket_number', 'like', $like)));
                })
                // yang menunggu verifikasi selalu di atas
                ->orderByRaw("CASE WHEN payment_status = 'pending' THEN 0 ELSE 1 END")
                ->latest('id')->paginate(15)->withQueryString(),
            'pendingCount' => Payment::where('payment_status', PaymentStatus::Pending->value)->count(),
            'total' => (float) Payment::where('payment_status', PaymentStatus::Paid->value)->sum('amount'),
            'active' => $status?->value,
        ]);
    }

    public function show(Payment $payment, PaymentService $svc)
    {
        $payment->load(['serviceOrder.customer', 'serviceOrder.device.brand', 'channel', 'reviewedBy']);

        return view('admin.payments.review', [
            'payment' => $payment,
            'order' => $payment->serviceOrder,
            'pay' => $svc->summary($payment->serviceOrder),
        ]);
    }

    public function approve(Request $request, Payment $payment, ManualPaymentService $svc)
    {
        $d = $request->validate(['received_amount' => ['nullable', 'numeric', 'gt:0', 'max:999999999']]);
        $svc->approve($payment, $request->user(), isset($d['received_amount']) ? (string) $d['received_amount'] : null);

        return redirect()->route('admin.payments.index')->with('status', "Pembayaran {$payment->payment_code} diterima.");
    }

    public function reject(Request $request, Payment $payment, ManualPaymentService $svc)
    {
        $d = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:300']]);
        $svc->reject($payment, $request->user(), $d['reason']);

        return redirect()->route('admin.payments.index')->with('status', "Pembayaran {$payment->payment_code} ditolak.");
    }
}
