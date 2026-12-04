<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        return view('customer.devices.index', [
            'devices' => $request->user()->customer->devices()->with(['category', 'brand'])->withCount('serviceOrders')->latest()->paginate(12),
        ]);
    }

    public function create()
    {
        return view('customer.devices.form', ['device' => new Device, 'categories' => Category::active()->orderBy('name')->get(), 'brands' => Brand::active()->orderBy('name')->get()]);
    }

    public function store(StoreDeviceRequest $request)
    {
        $request->user()->customer->devices()->create($request->deviceData());

        return redirect()->route('customer.devices.index')->with('status', 'Perangkat berhasil ditambahkan.');
    }

    public function edit(Request $request, int $device)
    {
        $device = $this->owned($request, $device);

        return view('customer.devices.form', ['device' => $device, 'categories' => Category::active()->orderBy('name')->get(), 'brands' => Brand::active()->orderBy('name')->get()]);
    }

    public function update(StoreDeviceRequest $request, int $device)
    {
        $device = $this->owned($request, $device);
        $device->update($request->deviceData());

        return redirect()->route('customer.devices.index')->with('status', 'Perangkat berhasil diperbarui.');
    }

    public function destroy(Request $request, int $device)
    {
        $device = $this->owned($request, $device);
        Gate::authorize('delete', $device);      // tidak boleh jika sudah punya riwayat service
        $device->delete();

        return redirect()->route('customer.devices.index')->with('status', 'Perangkat dihapus.');
    }

    /** Query ter-scope ke customer login => ID milik orang lain = 404 + policy sebagai lapis kedua. */
    private function owned(Request $request, int $id): Device
    {
        $device = $request->user()->customer->devices()->whereKey($id)->firstOrFail();
        Gate::authorize('update', $device);

        return $device;
    }
}
