<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceRequest;
use App\Http\Resources\DeviceResource;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('device.manage-own'), 403);

        return DeviceResource::collection($request->user()->customer->devices()->with(['category', 'brand'])->latest()->paginate(20));
    }

    public function store(StoreDeviceRequest $request)
    {
        $d = $request->user()->customer->devices()->create($request->validated());

        return (new DeviceResource($d->load(['category', 'brand'])))->response()->setStatusCode(201);
    }
}
