<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Enums\ImageType;
use App\Http\Requests\StoreServiceOrderRequest;
use App\Models\ServiceType;
use App\Services\ImageService;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;

class ServiceOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = $request->user()->customer->serviceOrders()
            ->with(['device.brand', 'serviceType'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('current_status', $s))
            ->latest()->paginate(10)->withQueryString();

        return view('customer.service-orders.index', ['orders' => $orders]);
    }

    public function create(Request $request)
    {
        return view('customer.service-orders.create', [
            'devices' => $request->user()->customer->devices()->with('brand')->get(),
            'serviceTypes' => ServiceType::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreServiceOrderRequest $request, ServiceOrderService $service, ImageService $images)
    {
        $order = $service->createOnline($request->user(), $request->validated());

        foreach ($request->file('images', []) as $file) {
            $images->store($order, $file, $request->user(), ImageType::Before, 'Foto pengajuan');
        }

        return redirect()->route('customer.tracking.show', $order)
            ->with('status', "Pengajuan berhasil! Nomor tiket Anda: {$order->ticket_number}");
    }
}
