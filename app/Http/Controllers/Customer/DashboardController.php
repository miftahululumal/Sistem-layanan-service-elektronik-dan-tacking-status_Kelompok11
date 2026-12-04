<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Enums\ApprovalStatus;
use App\Enums\ServiceStatus;
use App\Models\ServiceEstimate;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $customer = $user->customer ?? abort(403);
        $finals = [ServiceStatus::Rejected->value, ServiceStatus::Cancelled->value, ServiceStatus::PickedUp->value];

        return view('customer.dashboard', [
            'customer' => $customer,
            'orders' => $customer->serviceOrders()->with(['device.brand', 'serviceType'])->latest()->limit(5)->get(),
            'activeCount' => $customer->serviceOrders()->whereNotIn('current_status', $finals)->count(),
            'doneCount' => $customer->serviceOrders()->where('current_status', ServiceStatus::PickedUp->value)->count(),
            'deviceCount' => $customer->devices()->count(),
            'pendingEstimates' => ServiceEstimate::where('approval_status', ApprovalStatus::Pending->value)
                ->whereHas('serviceOrder', fn ($q) => $q->where('customer_id', $customer->id)
                    ->where('current_status', ServiceStatus::WaitingApproval->value))->count(),
            'devices' => $customer->devices()->with(['category', 'brand'])->latest()->limit(4)->get(),
            'notifications' => $user->notifications()->limit(4)->get(),
        ]);
    }
}
