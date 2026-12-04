<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Services\PaymentService;
use App\Services\TrackingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TrackingController extends Controller
{
    public function show(Request $request, string $ticket, TrackingService $tracking, PaymentService $payments)
    {
        $order = $this->owned($request, $ticket);

        return view('customer.tracking.show', [
            'order' => $order,
            't' => $tracking->forCustomer($order),
            'pay' => $payments->summary($order),
        ]);
    }

    /** Scoped lookup: tiket milik customer lain => 404 (tidak bocor keberadaannya). */
    public static function owned(Request $request, string $ticket): ServiceOrder
    {
        $order = $request->user()->customer->serviceOrders()->where('ticket_number', $ticket)->firstOrFail();
        Gate::authorize('view', $order);

        return $order;
    }
}
