<?php

namespace App\Http\Controllers\Owner;

use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceOrder;
use App\Services\ReportService;

class DashboardController extends Controller
{
    public function index(ReportService $r)
    {
        $f = $r->normalize(['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]);
        $all = $r->normalize(['from' => '2000-01-01', 'to' => now()->toDateString()]);

        return view('owner.dashboard', [
            'month' => $r->summary($f),
            'all' => $r->summary($all),
            'revenue6' => $r->monthlyRevenue(6),
            'byType' => $r->byServiceType($all),
            'techs' => $r->technicianPerformance($all),
            'rating' => round((float) Review::avg('rating'), 1),
            'unpaid' => ServiceOrder::whereNotNull('final_cost')->whereNotIn('current_status', [ServiceStatus::Cancelled->value, ServiceStatus::Rejected->value])->get()
                ->filter(fn ($o) => ! $o->isPaidOff())->count(),
            'paidTotal' => (float) Payment::where('payment_status', PaymentStatus::Paid->value)->sum('amount'),
        ]);
    }
}
