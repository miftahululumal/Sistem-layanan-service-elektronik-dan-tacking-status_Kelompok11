<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tech = $request->user()->technician ?? abort(403);
        $status = ServiceStatus::tryFrom((string) $request->query('status'));

        // hanya order yang sedang/pernah ditugaskan ke teknisi ini
        $orders = ServiceOrder::whereHas('assignments', fn ($a) => $a->where('technician_id', $tech->id))
            ->with(['customer', 'device.brand', 'serviceType'])
            ->when($status, fn ($q) => $q->where('current_status', $status->value))
            ->latest()->paginate(10)->withQueryString();

        return view('technician.tasks.index', ['orders' => $orders]);
    }

    public function show(ServiceOrder $order, PaymentService $payments)
    {
        Gate::authorize('view', $order);
        $order->load(['customer', 'device.category', 'device.brand', 'serviceType', 'histories.updatedBy', 'diagnostics.technician.user', 'estimates', 'images', 'assignments.technician.user']);

        $next = collect($order->current_status->allowedNext())
            ->filter(fn (ServiceStatus $s) => in_array(Role::Technician, $s->settableBy(), true) && $s !== ServiceStatus::WaitingApproval)->values();

        return view('technician.tasks.work', [
            'order' => $order,
            'pay' => $payments->summary($order),
            'canWork' => Gate::allows('work', $order),
            'nextStatuses' => $next,
        ]);
    }
}
