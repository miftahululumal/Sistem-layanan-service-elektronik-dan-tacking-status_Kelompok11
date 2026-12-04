<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDiagnosticRequest;
use App\Http\Requests\StoreEstimateRequest;
use App\Models\ServiceOrder;
use App\Services\ServiceOrderService;
use Illuminate\Support\Facades\Gate;

class DiagnosticController extends Controller
{
    public function store(StoreDiagnosticRequest $request, ServiceOrder $order, ServiceOrderService $service)
    {
        Gate::authorize('work', $order);
        $service->addDiagnostic($order, $request->user()->technician, $request->validated());

        return back()->with('status', 'Diagnosis tersimpan.');
    }

    public function estimate(StoreEstimateRequest $request, ServiceOrder $order, ServiceOrderService $service)
    {
        Gate::authorize('work', $order);
        $service->createEstimate($order, $request->validated(), $request->user());

        return back()->with('status', 'Estimasi dikirim ke pelanggan untuk persetujuan.');
    }
}
