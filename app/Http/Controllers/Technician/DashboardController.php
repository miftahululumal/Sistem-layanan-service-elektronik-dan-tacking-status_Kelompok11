<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tech = $request->user()->technician ?? abort(403);
        $mine = fn () => ServiceOrder::whereHas('assignments', fn ($a) => $a->where('technician_id', $tech->id)->where('assignment_status', 'active'));
        $c = fn (ServiceStatus ...$s) => $mine()->whereIn('current_status', array_map(fn ($x) => $x->value, $s))->count();

        return view('technician.dashboard', [
            'tech' => $tech,
            'cards' => [
                'waiting' => $c(ServiceStatus::WaitingInspection),
                'inspecting' => $c(ServiceStatus::Inspecting, ServiceStatus::WaitingApproval),
                'repairing' => $c(ServiceStatus::Repairing, ServiceStatus::WaitingSparepart),
                'testing' => $c(ServiceStatus::Testing),
                'done' => ServiceOrder::whereHas('assignments', fn ($a) => $a->where('technician_id', $tech->id))
                    ->whereIn('current_status', [ServiceStatus::Completed->value, ServiceStatus::ReadyForPickup->value, ServiceStatus::PickedUp->value])->count(),
            ],
            'tasks' => $mine()->with(['customer', 'device.brand', 'serviceType'])->latest()->limit(6)->get(),
        ]);
    }
}
