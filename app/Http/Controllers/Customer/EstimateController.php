<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceEstimate;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EstimateController extends Controller
{
    public function respond(Request $request, string $ticket, int $estimate, ServiceOrderService $service)
    {
        $order = TrackingController::owned($request, $ticket);
        $estimate = ServiceEstimate::where('service_order_id', $order->id)->whereKey($estimate)->firstOrFail();
        Gate::authorize('respondEstimate', [$order, $estimate]);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $service->respondEstimate($estimate, $data['decision'] === 'approve', $data['customer_note'] ?? null);

        return back()->with('status', $data['decision'] === 'approve'
            ? 'Estimasi disetujui. Perbaikan akan segera dimulai.'
            : 'Estimasi ditolak. Admin akan menghubungi Anda.');
    }
}
