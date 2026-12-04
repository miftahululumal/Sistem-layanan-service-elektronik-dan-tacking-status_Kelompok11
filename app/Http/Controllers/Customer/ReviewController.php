<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReviewRequest;
use Illuminate\Support\Facades\Gate;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, string $ticket)
    {
        $order = TrackingController::owned($request, $ticket);
        Gate::authorize('review', $order);     // sudah selesai, milik sendiri, belum pernah diulas

        $order->review()->create([
            'customer_id' => $order->customer_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        return back()->with('status', 'Terima kasih atas ulasan Anda!');
    }
}
