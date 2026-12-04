<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\ServiceStatus;
use App\Models\Payment;
use App\Models\ServiceOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function normalize(array $f): array
    {
        return [
            'from' => $f['from'] ?? now()->startOfMonth()->toDateString(),
            'to' => $f['to'] ?? now()->toDateString(),
            'status' => $f['status'] ?? null,
            'service_type_id' => $f['service_type_id'] ?? null,
            'technician_id' => $f['technician_id'] ?? null,
            'channel' => $f['channel'] ?? null,
        ];
    }

        public function orders(array $f): Builder
    {
        return ServiceOrder::query()
            ->whereBetween('service_orders.created_at', [$f['from'].' 00:00:00', $f['to'].' 23:59:59'])
            ->when($f['status'], fn ($q, $v) => $q->where('service_orders.current_status', $v))
            ->when($f['service_type_id'], fn ($q, $v) => $q->where('service_orders.service_type_id', $v))
            ->when($f['channel'], fn ($q, $v) => $q->where('service_orders.channel', $v))
            ->when($f['technician_id'], fn ($q, $v) => $q->whereHas('assignments', fn ($a) => $a->where('technician_id', $v)));
    }

    public function summary(array $f): array
    {
        $byStatus = (clone $this->orders($f))->select('service_orders.current_status', DB::raw('count(*) as c'))
            ->groupBy('service_orders.current_status')->pluck('c', 'current_status')->all();

        $count = fn (array $statuses) => array_sum(array_map(fn (ServiceStatus $s) => $byStatus[$s->value] ?? 0, $statuses));

        $revenue = Payment::where('payment_status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$f['from'].' 00:00:00', $f['to'].' 23:59:59'])
            ->whereHas('serviceOrder', function ($q) use ($f) {
                $q->when($f['service_type_id'], fn ($x, $v) => $x->where('service_type_id', $v))
                    ->when($f['channel'], fn ($x, $v) => $x->where('channel', $v))
                    ->when($f['technician_id'], fn ($x, $v) => $x->whereHas('assignments', fn ($a) => $a->where('technician_id', $v)));
            })->sum('amount');

        return [
            'total' => array_sum($byStatus),
            'done' => $count([ServiceStatus::Completed, ServiceStatus::ReadyForPickup, ServiceStatus::PickedUp]),
            'ongoing' => $count([ServiceStatus::PendingConfirmation, ServiceStatus::Accepted, ServiceStatus::WaitingInspection, ServiceStatus::Inspecting, ServiceStatus::WaitingApproval, ServiceStatus::WaitingSparepart, ServiceStatus::Repairing, ServiceStatus::Testing]),
            'cancelled' => $count([ServiceStatus::Cancelled]),
            'rejected' => $count([ServiceStatus::Rejected]),
            'revenue' => (string) $revenue,
            'by_status' => $byStatus,
        ];
    }

    public function byServiceType(array $f)
    {
        return (clone $this->orders($f))->join('service_types', 'service_types.id', '=', 'service_orders.service_type_id')
            ->select('service_types.name', DB::raw('count(*) as c'))->groupBy('service_types.name')->orderByDesc('c')->get();
    }

    public function technicianPerformance(array $f)
    {
        return DB::table('service_assignments as a')
            ->join('technicians as t', 't.id', '=', 'a.technician_id')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->join('service_orders as o', 'o.id', '=', 'a.service_order_id')
            ->whereIn('a.assignment_status', ['active', 'completed'])
            ->whereBetween('o.created_at', [$f['from'].' 00:00:00', $f['to'].' 23:59:59'])
            ->groupBy('t.id', 'u.name')
            ->selectRaw("u.name, count(distinct o.id) as total, count(distinct case when o.current_status in ('completed','ready_for_pickup','picked_up') then o.id end) as done")
            ->orderByDesc('total')->get();
    }

    /** Pendapatan per bulan (6 bulan terakhir) berdasarkan pembayaran PAID. */
    public function monthlyRevenue(int $months = 6): array
    {
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = now()->startOfMonth()->subMonths($i);
            $out[] = [
                'label' => $d->translatedFormat('M'),
                'value' => (float) Payment::where('payment_status', PaymentStatus::Paid->value)
                    ->whereBetween('paid_at', [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()])->sum('amount'),
            ];
        }

        return $out;
    }
}
