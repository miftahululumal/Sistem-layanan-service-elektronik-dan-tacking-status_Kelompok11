<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\ServiceStatus;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Services\ReportService;
use App\Support\Codes;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected string $prefix = 'admin';

    protected function filters(Request $request, ReportService $r): array
    {
        $d = $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:'.implode(',', ServiceStatus::options())],
            'service_type_id' => ['nullable', 'integer'], 'technician_id' => ['nullable', 'integer'],
            'channel' => ['nullable', 'in:online,offline'],
        ]);

        return $r->normalize($d);
    }

    public function index(Request $request, ReportService $r)
    {
        $f = $this->filters($request, $r);

        return view('reports.index', [
            'f' => $f,
            'prefix' => $this->prefix,
            'summary' => $r->summary($f),
            'byType' => $r->byServiceType($f),
            'techs' => $r->technicianPerformance($f),
            'orders' => $r->orders($f)->with(['customer', 'device.brand', 'serviceType'])->latest()->paginate(15)->withQueryString(),
            'serviceTypes' => ServiceType::orderBy('name')->get(['id', 'name']),
            'technicians' => Technician::with('user:id,name')->get(),
            'statuses' => ServiceStatus::cases(),
        ]);
    }

    public function csv(Request $request, ReportService $r)
    {
        $f = $this->filters($request, $r);

        return response()->streamDownload(function () use ($r, $f) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tiket', 'Tanggal', 'Pelanggan', 'Perangkat', 'Layanan', 'Channel', 'Status', 'Biaya Final']);
            $r->orders($f)->with(['customer', 'device.brand', 'serviceType'])->latest()->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $o) {
                    fputcsv($out, array_map([Codes::class, 'csvSafe'], [
                        $o->ticket_number, $o->created_at->format('Y-m-d H:i'), $o->customer->name, $o->device->full_name,
                        $o->serviceType->name, $o->channel->label(), $o->current_status->label(), $o->final_cost ?? 0,
                    ]));
                }
            });
            fclose($out);
        }, 'laporan-service-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
