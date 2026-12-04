<?php

namespace App\Http\Controllers\Customer;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Support\Billing;
use Illuminate\Http\Request;

/** Tagihan: daftar order yang masih harus dibayar + halaman pembayarannya (tetap di menu Tagihan). */
class BillController extends Controller
{
    public function index(Request $request)
    {
        $customer = $request->user()->customer ?? abort(403);

        $bills = Billing::unpaidOrders($customer)->with(['device.brand', 'serviceType'])
            ->withCount(['payments as pending_count' => fn ($q) => $q->where('payment_status', PaymentStatus::Pending->value)])
            ->latest()->get();

        return view('customer.bills', ['bills' => $bills]);
    }

    /** Halaman bayar untuk satu tagihan. Tiket milik orang lain => 404. */
    public function show(Request $request, string $ticket, PaymentService $payments)
    {
        $order = TrackingController::owned($request, $ticket);
        $order->load(['device.brand', 'serviceType']);

        return view('customer.bill-detail', ['order' => $order, 'pay' => $payments->summary($order)]);
    }
}
