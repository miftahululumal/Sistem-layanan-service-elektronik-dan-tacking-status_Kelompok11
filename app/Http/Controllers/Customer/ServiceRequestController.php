<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ServiceType;
use Illuminate\Http\Request;

/** Halaman "Ajukan Service" (form pengajuan; penyimpanannya tetap di ServiceOrderController@store). */
class ServiceRequestController extends Controller
{
    public function create(Request $request)
    {
        return view('customer.service-orders.request', [
            'devices' => $request->user()->customer->devices()->with('brand')->get(),
            'serviceTypes' => ServiceType::active()->orderBy('name')->get(),
        ]);
    }
}
