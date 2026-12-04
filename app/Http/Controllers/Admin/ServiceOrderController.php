<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\ApprovalStatus;
use App\Enums\ImageType;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Http\Requests\StoreOfflineOrderRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ServiceEstimate;
use App\Models\ServiceOrder;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Services\ImageService;
use App\Services\PaymentService;
use App\Services\ServiceOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ServiceOrderController extends Controller
{
    public const SORTS = ['created_at', 'ticket_number', 'current_status', 'channel'];

    public function index(Request $request)
    {
        // whitelist kolom sort => tidak ada input mentah ke ORDER BY (anti SQL injection)
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        $status = ServiceStatus::tryFrom((string) $request->query('status'));

        $orders = ServiceOrder::with(['customer', 'device.brand', 'serviceType', 'activeAssignment.technician.user'])
            ->search($request->query('q'))
            ->when($status, fn ($q) => $q->where('current_status', $status->value))
            ->when(in_array($request->query('channel'), ['online', 'offline'], true), fn ($q) => $q->where('channel', $request->query('channel')))
            ->orderBy($sort, $dir)->paginate(12)->withQueryString();

        return view('admin.service-orders.index', ['orders' => $orders, 'sort' => $sort, 'dir' => $dir]);
    }

    public function create()
    {
        return view('admin.service-orders.create', [
            'customers' => Customer::orderBy('name')->limit(500)->get(['id', 'name', 'phone', 'customer_code']),
            'categories' => Category::active()->orderBy('name')->get(),
            'brands' => Brand::active()->orderBy('name')->get(),
            'serviceTypes' => ServiceType::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreOfflineOrderRequest $request, ServiceOrderService $service, ImageService $images)
    {
        $data = $request->validated();
        $data['brand_id'] = Brand::resolveId($data['brand_id'] ?? null, $data['brand_other'] ?? null, $data['category_id'] ?? null);
        unset($data['brand_other']);

        $order = $service->createOffline($request->user(), $data);

        foreach ($request->file('images', []) as $file) {
            $images->store($order, $file, $request->user(), ImageType::Before, 'Kondisi awal');
        }

        return redirect()->route('admin.service-orders.show', $order)->with('status', "Service offline dicatat. Tiket: {$order->ticket_number}");
    }

    public function show(ServiceOrder $order, PaymentService $payments)
    {
        Gate::authorize('manage', $order);
        $order->load(['customer.user', 'device.category', 'device.brand', 'serviceType', 'histories.updatedBy', 'assignments.technician.user',
            'diagnostics.technician.user', 'estimates', 'images', 'payments.receivedBy', 'review', 'creator']);

        $next = collect($order->current_status->allowedNext())->filter(fn (ServiceStatus $s) => in_array(Role::Admin, $s->settableBy(), true) && $s !== ServiceStatus::WaitingApproval)->values();

        return view('admin.service-orders.detail', [
            'order' => $order,
            'nextStatuses' => $next,
            'technicians' => Technician::with('user')->whereHas('user', fn ($q) => $q->where('is_active', true))->get(),
            'pay' => $payments->summary($order),
            'pendingEstimate' => $order->estimates->first()?->approval_status === ApprovalStatus::Pending ? $order->estimates->first() : null,
        ]);
    }

    public function status(Request $request, ServiceOrder $order, ServiceOrderService $service)
    {
        Gate::authorize('manage', $order);
        $d = $request->validate(['status' => ['required', 'in:'.implode(',', ServiceStatus::options())], 'note' => ['nullable', 'string', 'max:500']]);
        $service->changeStatus($order, ServiceStatus::from($d['status']), $request->user(), $d['note'] ?? null);

        return back()->with('status', 'Status diperbarui.');
    }

    public function assign(Request $request, ServiceOrder $order, ServiceOrderService $service)
    {
        Gate::authorize('manage', $order);

        // bila sudah ada teknisi aktif, ini adalah penggantian dan alasan wajib diisi
        $isChange = $order->assignments()->where('assignment_status', 'active')->exists();
        $d = $request->validate([
            'technician_id' => ['required', 'integer', 'exists:technicians,id'],
            'notes' => [$isChange ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
        ], ['notes.required' => 'Alasan penggantian teknisi wajib diisi.']);

        $service->assign($order, Technician::with('user')->findOrFail($d['technician_id']), $request->user(), $d['notes'] ?? null);

        return back()->with('status', $isChange ? 'Teknisi berhasil diganti. Teknisi baru melanjutkan progres.' : 'Teknisi berhasil ditugaskan.');
    }

    public function respondOffline(Request $request, ServiceOrder $order, int $estimate, ServiceOrderService $service)
    {
        Gate::authorize('manage', $order);
        $est = ServiceEstimate::where('service_order_id', $order->id)->whereKey($estimate)->firstOrFail();
        $d = $request->validate(['decision' => ['required', 'in:approve,reject'], 'customer_note' => ['required', 'string', 'max:500']]);
        $service->respondEstimate($est, $d['decision'] === 'approve', $d['customer_note'], $request->user());

        return back()->with('status', 'Respons pelanggan dicatat.');
    }

    public function receipt(ServiceOrder $order, PaymentService $payments)
    {
        Gate::authorize('manage', $order);
        $order->load(['customer', 'device.brand', 'serviceType', 'payments' => fn ($q) => $q->where('payment_status', 'paid')]);

        return view('admin.service-orders.receipt', ['order' => $order, 'pay' => $payments->summary($order)]);
    }
}
