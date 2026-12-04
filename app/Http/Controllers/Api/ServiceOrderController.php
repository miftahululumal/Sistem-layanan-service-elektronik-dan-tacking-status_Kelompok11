<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\StoreServiceOrderRequest;
use App\Http\Resources\ServiceOrderResource;
use App\Models\ServiceEstimate;
use App\Models\ServiceOrder;
use App\Services\PaymentService;
use App\Services\ServiceOrderService;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServiceOrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $status = ServiceStatus::tryFrom((string) $request->query('status'));

        $q = ServiceOrder::with(['device.category', 'device.brand', 'serviceType', 'customer'])
            ->when($status, fn ($x) => $x->where('current_status', $status->value));

        // Scoping per role (RBAC + anti-IDOR pada level query)
        match ($user->role) {
            Role::Customer => $q->where('customer_id', $user->customer?->id ?? 0),
            Role::Technician => $q->whereHas('assignments', fn ($a) => $a->where('technician_id', $user->technician?->id ?? 0)),
            default => null,
        };

        return ServiceOrderResource::collection($q->latest()->paginate(min((int) $request->query('per_page', 15), 50)));
    }

    public function show(ServiceOrder $order, PaymentService $payments): JsonResponse
    {
        Gate::authorize('view', $order);
        $order->load(['device.category', 'device.brand', 'serviceType', 'customer']);

        return response()->json(['data' => (new ServiceOrderResource($order))->resolve(), 'payment' => $payments->summary($order)]);
    }

    public function store(StoreServiceOrderRequest $request, ServiceOrderService $service): JsonResponse
    {
        $order = $service->createOnline($request->user(), $request->validated());

        return (new ServiceOrderResource($order->load(['device.category', 'device.brand', 'serviceType'])))->response()->setStatusCode(201);
    }

    public function tracking(Request $request, ServiceOrder $order, TrackingService $tracking): JsonResponse
    {
        Gate::authorize('view', $order);
        $t = $tracking->forCustomer($order);

        return response()->json([
            'ticket_number' => $order->ticket_number,
            'status' => ['value' => $order->current_status->value, 'label' => $order->current_status->label()],
            'stage' => $t['stage'],
            'timeline' => $t['timeline']->map(fn ($e) => ['status' => $e['label'], 'note' => $e['note'], 'by' => $e['by'], 'at' => $e['at']->toIso8601String()]),
            'estimates' => $t['estimates']->map(fn ($e) => ['id' => $e->id, 'labor_cost' => $e->labor_cost, 'parts_cost' => $e->parts_cost, 'total' => $e->total_estimate, 'approval_status' => $e->approval_status->value]),
        ]);
    }

    public function status(Request $request, ServiceOrder $order, ServiceOrderService $service): JsonResponse
    {
        $user = $request->user();
        abort_unless(Gate::allows('manage', $order) || Gate::allows('work', $order), 403);

        $d = $request->validate(['status' => ['required', 'in:'.implode(',', ServiceStatus::options())], 'note' => ['nullable', 'string', 'max:500']]);
        $order = $service->changeStatus($order, ServiceStatus::from($d['status']), $user, $d['note'] ?? null);

        return response()->json(['ticket_number' => $order->ticket_number, 'status' => $order->current_status->value]);
    }

    public function respondEstimate(Request $request, ServiceOrder $order, int $estimate, ServiceOrderService $service): JsonResponse
    {
        Gate::authorize('view', $order);
        $est = ServiceEstimate::where('service_order_id', $order->id)->whereKey($estimate)->firstOrFail();
        Gate::authorize('respondEstimate', [$order, $est]);

        $d = $request->validate(['decision' => ['required', 'in:approve,reject'], 'customer_note' => ['nullable', 'string', 'max:500']]);
        $est = $service->respondEstimate($est, $d['decision'] === 'approve', $d['customer_note'] ?? null);

        return response()->json(['estimate_id' => $est->id, 'approval_status' => $est->approval_status->value]);
    }

    public function storePayment(StorePaymentRequest $request, ServiceOrder $order, PaymentService $payments): JsonResponse
    {
        Gate::authorize('manage', $order);
        $p = $payments->record($order, $request->user(), $request->validated());

        return response()->json(['payment_code' => $p->payment_code, 'summary' => $payments->summary($order)], 201);
    }
}
