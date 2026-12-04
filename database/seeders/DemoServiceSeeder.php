<?php

namespace Database\Seeders;

use App\Enums\Channel;
use App\Enums\ServiceStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ServiceOrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Data contoh agar semua dashboard/animasi langsung terisi. Hanya untuk lokal/dev. */
class DemoServiceSeeder extends Seeder
{
    private ServiceOrderService $svc;
    private PaymentService $pay;
    private User $admin;

    public function run(): void
    {
        if (ServiceOrder::exists()) {
            return;
        }
        $this->svc = app(ServiceOrderService::class);
        $this->pay = app(PaymentService::class);
        $this->admin = User::where('email', 'admin@eservice.test')->firstOrFail();

        $c1 = User::where('email', 'pelanggan1@eservice.test')->firstOrFail();
        $c2 = User::where('email', 'pelanggan2@eservice.test')->firstOrFail();
        $t1 = Technician::whereHas('user', fn ($q) => $q->where('email', 'teknisi1@eservice.test'))->firstOrFail();
        $t2 = Technician::whereHas('user', fn ($q) => $q->where('email', 'teknisi2@eservice.test'))->firstOrFail();

        $dev = fn (User $u, string $cat, string $brand, string $model) => $u->customer->devices()->create([
            'category_id' => Category::where('name', $cat)->value('id'), 'brand_id' => Brand::where('name', $brand)->value('id'), 'model' => $model,
        ]);
        $type = fn (string $n) => ServiceType::where('name', $n)->value('id');

        $laptop = $dev($c1, 'Laptop', 'Asus', 'VivoBook 14 X415');
        $printer = $dev($c1, 'Printer', 'Epson', 'L3210');
        $tv = $dev($c2, 'TV', 'Samsung', 'UA43 Smart TV');
        $pc = $dev($c2, 'Komputer', 'HP', 'ProDesk 400 G6');

        // --- riwayat selesai & lunas (grafik pendapatan 5 bulan terakhir) ---
        foreach ([[150, $laptop, 'Perbaikan Hardware', $t1, 250000, 100000, 5], [120, $tv, 'Service Panel / Layar', $t2, 450000, 350000, 4], [92, $pc, 'Instal Ulang OS / Software', $t1, 100000, 0, 5], [61, $printer, 'Pembersihan & Maintenance', $t2, 75000, 25000, 4], [33, $laptop, 'Penggantian Sparepart', $t1, 200000, 600000, 5], [12, $tv, 'Diagnosis & Pengecekan', $t2, 50000, 0, 4], [4, $pc, 'Perbaikan Hardware', $t1, 150000, 220000, 5]] as [$ago, $d, $st, $tech, $labor, $parts, $rating]) {
            $owner = $d->customer->user;
            $o = $this->fullFlow($owner, $d, $type($st), $tech, $labor, $parts);
            $o->review()->create(['customer_id' => $o->customer_id, 'rating' => $rating, 'comment' => ['Pelayanan cepat dan transparan, status mudah dipantau!', 'Teknisi ramah, biaya sesuai estimasi.', 'Perangkat kembali normal. Terima kasih!'][$rating % 3]]);
            $this->backdate($o, $ago);
        }

        // --- berbagai status aktif ---
        $this->svc->createOnline($c1, ['device_id' => $printer->id, 'service_type_id' => $type('Pembersihan & Maintenance'), 'complaint' => 'Hasil cetak bergaris dan tinta tidak keluar sempurna.']);

        $o = $this->svc->createOnline($c2, ['device_id' => $tv->id, 'service_type_id' => $type('Diagnosis & Pengecekan'), 'complaint' => 'TV menyala sebentar lalu mati sendiri, ada bunyi klik.']);
        $this->toWaitingApproval($o, $t2, 'Power supply board drop tegangan, kapasitor menggembung.', 120000, 180000);

        $o = $this->svc->createOnline($c1, ['device_id' => $laptop->id, 'service_type_id' => $type('Perbaikan Hardware'), 'complaint' => 'Laptop sangat lambat dan kipas berisik, kadang restart sendiri.']);
        $this->toWaitingApproval($o, $t1, 'Pasta thermal kering, kipas kotor, SSD sehat.', 100000, 0);
        $est = $o->estimates()->first();
        $this->svc->respondEstimate($est, true, 'Setuju, silakan dikerjakan.');

        $o = $this->svc->createOffline($this->admin, ['customer_name' => 'Pak Haji Slamet', 'customer_phone' => '081355550000', 'category_id' => Category::where('name', 'Audio')->value('id'), 'brand_id' => Brand::where('name', 'Sony')->value('id'), 'model' => 'Home Theater HT-S20R', 'service_type_id' => $type('Diagnosis & Pengecekan'), 'complaint' => 'Salah satu speaker tidak bersuara.']);

        $o = $this->svc->createOnline($c2, ['device_id' => $pc->id, 'service_type_id' => $type('Instal Ulang OS / Software'), 'complaint' => 'Ingin instal ulang karena terkena virus.']);
        $this->svc->changeStatus($o, ServiceStatus::Rejected, $this->admin, 'Layanan instal ulang sementara penuh. Silakan ajukan kembali minggu depan.');
    }

    private function toWaitingApproval(ServiceOrder $o, Technician $tech, string $diag, $labor, $parts): void
    {
        $this->svc->changeStatus($o, ServiceStatus::Accepted, $this->admin, 'Pengajuan diterima.');
        $this->svc->assign($o->fresh(), $tech, $this->admin, 'Prioritas.');
        $this->svc->changeStatus($o->fresh(), ServiceStatus::Inspecting, $tech->user, 'Mulai pemeriksaan.');
        $d = $this->svc->addDiagnostic($o->fresh(), $tech, ['diagnosis' => $diag, 'damage_level' => 'sedang', 'recommended_action' => 'Servis & penggantian komponen terkait.']);
        $this->svc->createEstimate($o->fresh(), ['diagnostic_id' => $d->id, 'labor_cost' => $labor, 'parts_cost' => $parts], $tech->user);
    }

    private function fullFlow(User $customerUser, $device, int $typeId, Technician $tech, $labor, $parts): ServiceOrder
    {
        $o = $this->svc->createOnline($customerUser, ['device_id' => $device->id, 'service_type_id' => $typeId, 'complaint' => 'Perangkat bermasalah dan perlu diperiksa teknisi.']);
        $this->toWaitingApproval($o, $tech, 'Ditemukan kerusakan komponen, perlu perbaikan.', $labor, $parts);
        $this->svc->respondEstimate($o->estimates()->first(), true, 'Setuju.');
        $this->svc->changeStatus($o->fresh(), ServiceStatus::Testing, $tech->user, 'Pengujian fungsi.');
        $this->svc->changeStatus($o->fresh(), ServiceStatus::Completed, $tech->user, 'Perbaikan selesai.');
        $this->svc->changeStatus($o->fresh(), ServiceStatus::ReadyForPickup, $this->admin, 'Silakan diambil di toko.');
        $o = $o->fresh();
        $this->pay->record($o, $this->admin, ['amount' => $o->final_cost, 'payment_method' => 'cash', 'payment_status' => 'paid']);
        $this->svc->changeStatus($o->fresh(), ServiceStatus::PickedUp, $this->admin, 'Unit diserahkan.');

        return $o->fresh();
    }

    /** Mundurkan tanggal order (untuk grafik); memakai query builder karena riwayat append-only. */
    private function backdate(ServiceOrder $o, int $daysAgo): void
    {
        $base = now()->subDays($daysAgo);
        DB::table('service_orders')->where('id', $o->id)->update(['created_at' => $base, 'received_at' => $base, 'completed_at' => $base->copy()->addDays(2), 'picked_up_at' => $base->copy()->addDays(3)]);
        DB::table('service_status_histories')->where('service_order_id', $o->id)->update(['created_at' => $base->copy()->addHours(3)]);
        DB::table('payments')->where('service_order_id', $o->id)->update(['paid_at' => $base->copy()->addDays(3), 'created_at' => $base->copy()->addDays(3)]);
        DB::table('service_estimates')->where('service_order_id', $o->id)->update(['approved_at' => $base->copy()->addDay()]);
        DB::table('reviews')->where('service_order_id', $o->id)->update(['created_at' => $base->copy()->addDays(4)]);
    }
}
