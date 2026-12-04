<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Admin\ReportController as BaseReport;
use App\Models\ServiceOrder;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;

/** Owner: laporan penuh, read-only. */
class ReportController extends BaseReport
{
    protected string $prefix = 'owner';

    public function show(ServiceOrder $order, PaymentService $payments)
    {
        Gate::authorize('view', $order);
        $order->load(['customer', 'device.category', 'device.brand', 'serviceType', 'histories.updatedBy', 'assignments.technician.user',
            'diagnostics.technician.user', 'estimates', 'images', 'payments.receivedBy', 'review']);

        return view('owner.orders.show', ['order' => $order, 'pay' => $payments->summary($order)]);
    }
}
