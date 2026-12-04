<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Enums\ServiceStatus;
use App\Models\ServiceOrder;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProgressController extends Controller
{
    public function update(Request $request, ServiceOrder $order, ServiceOrderService $service)
    {
        Gate::authorize('work', $order);
        $d = $request->validate(['status' => ['required', 'in:'.implode(',', ServiceStatus::options())], 'note' => ['nullable', 'string', 'max:500']]);
        $service->changeStatus($order, ServiceStatus::from($d['status']), $request->user(), $d['note'] ?? null);

        return back()->with('status', 'Progres diperbarui.');
    }
}
