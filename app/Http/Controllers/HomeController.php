<?php

namespace App\Http\Controllers;

use App\Enums\ServiceStatus;
use App\Models\Category;
use App\Models\Review;
use App\Models\ServiceOrder;
use App\Models\Technician;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        // Hanya data agregat/anonim yang tampil di halaman publik
        $stats = Cache::remember('landing.stats', 300, fn () => [
            'orders' => ServiceOrder::count(),
            'done' => ServiceOrder::whereIn('current_status', [ServiceStatus::Completed->value, ServiceStatus::ReadyForPickup->value, ServiceStatus::PickedUp->value])->count(),
            'technicians' => Technician::count(),
            'rating' => round((float) Review::avg('rating'), 1),
        ]);

        return view('welcome', [
            'stats' => $stats,
            'categories' => Category::active()->orderBy('name')->limit(8)->get(),
            'reviews' => Review::with('customer:id,name')->whereNotNull('comment')->where('rating', '>=', 4)->latest()->limit(6)->get(),
        ]);
    }
}
