<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Models\Payment;
use App\Models\ServiceOrder;

class DashboardController extends Controller
{
    public function index()
    {
        $s = fn (ServiceStatus ...$st) => ServiceOrder::whereIn('current_status', array_map(fn ($x) => $x->value, $st))->count();

        $days = collect(range(6, 0))->map(function ($i) {
            $d = now()->subDays($i);

            return ['label' => $d->translatedFormat('D'), 'value' => ServiceOrder::whereDate('created_at', $d->toDateString())->count()];
        })->values()->all();

        $paidSum = fn ($from) => (float) Payment::where('payment_status', PaymentStatus::Paid->value)->where('paid_at', '>=', $from)->sum('amount');

        return view('admin.dashboard', [
            'cards' => [
                'pending' => $s(ServiceStatus::PendingConfirmation),
                'waiting' => $s(ServiceStatus::Accepted, ServiceStatus::WaitingInspection, ServiceStatus::Inspecting, ServiceStatus::WaitingApproval),
                'working' => $s(ServiceStatus::WaitingSparepart, ServiceStatus::Repairing, ServiceStatus::Testing),
                'ready' => $s(ServiceStatus::Completed, ServiceStatus::ReadyForPickup),
                'today' => ServiceOrder::whereDate('created_at', today())->count(),
                'revenue_today' => $paidSum(today()),
                'revenue_month' => $paidSum(now()->startOfMonth()),
            ],
            'days' => $days,
            'recent' => ServiceOrder::with(['customer', 'device.brand', 'serviceType'])->latest()->limit(8)->get(),
            'attention' => ServiceOrder::with(['customer', 'device'])->where('current_status', ServiceStatus::PendingConfirmation->value)->oldest()->limit(5)->get(),
        ]);
    }
}
