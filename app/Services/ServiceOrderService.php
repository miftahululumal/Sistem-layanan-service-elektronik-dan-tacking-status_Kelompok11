<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\AssignmentStatus;
use App\Enums\Channel;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\ServiceStatus;
use App\Models\Customer;
use App\Models\ServiceAssignment;
use App\Models\ServiceDiagnostic;
use App\Models\ServiceEstimate;
use App\Models\ServiceOrder;
use App\Models\ServiceStatusHistory;
use App\Models\Technician;
use App\Models\User;
use App\Support\Codes;
use App\Support\Notifier;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceOrderService
{
    public function __construct(private TicketNumberService $tickets)
    {
    }

    // ------------------------------------------------------------------ pembuatan order

    public function createOnline(User $user, array $data): ServiceOrder
    {
        $customer = $user->customer ?? abort(403, 'Profil pelanggan tidak ditemukan.');
        // relasi ter-scope ke customer => perangkat milik orang lain => 404 (anti-IDOR)
        $device = $customer->devices()->findOrFail($data['device_id']);

        $order = $this->persist([
            'customer_id' => $customer->id,
            'device_id' => $device->id,
            'service_type_id' => $data['service_type_id'],
            'channel' => Channel::Online,
            'complaint' => $data['complaint'],
        ], $user, ServiceStatus::PendingConfirmation, 'Pengajuan service online dibuat pelanggan.');

        Notifier::toAdmins('Pengajuan service baru', "Tiket {$order->ticket_number} menunggu konfirmasi.", 'order', route('admin.service-orders.show', $order));

        return $order;
    }

    public function createOffline(User $admin, array $data): ServiceOrder
    {
        return DB::transaction(function () use ($admin, $data) {
            if (! empty($data['customer_id'])) {
                $customer = Customer::findOrFail($data['customer_id']);
            } else {
                $customer = Customer::create([
                    'customer_code' => Codes::placeholder(),
                    'name' => $data['customer_name'],
                    'phone' => $data['customer_phone'],
                    'email' => $data['customer_email'] ?? null,
                    'address' => $data['customer_address'] ?? null,
                ]);
                Codes::assign($customer, 'CUS-', 'customer_code');
            }

            if (! empty($data['device_id'])) {
                $device = $customer->devices()->findOrFail($data['device_id']);   // wajib milik customer yg sama
            } else {
                $device = $customer->devices()->create([
                    'category_id' => $data['category_id'],
                    'brand_id' => $data['brand_id'] ?? null,
                    'model' => $data['model'],
                    'serial_number' => $data['serial_number'] ?? null,
                    'description' => $data['device_description'] ?? null,
                ]);
            }

            return $this->persist([
                'customer_id' => $customer->id,
                'device_id' => $device->id,
                'service_type_id' => $data['service_type_id'],
                'channel' => Channel::Offline,
                'complaint' => $data['complaint'],
                'received_at' => now(),
            ], $admin, ServiceStatus::Accepted, 'Unit diterima langsung oleh admin (offline).');
        });
    }

    private function persist(array $attrs, ?User $by, ServiceStatus $status, string $desc): ServiceOrder
    {
        $attempts = 5;
        for ($i = 1; $i <= $attempts; $i++) {
            try {
                return DB::transaction(function () use ($attrs, $by, $status, $desc) {
                    $order = ServiceOrder::create($attrs + [
                        'ticket_number' => $this->tickets->generate(),
                        'current_status' => $status,
                        'created_by' => $by?->id,
                    ]);
                    $this->history($order, null, $status, $desc, $by);

                    return $order;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($i === $attempts) {
                    throw $e;
                }
            }
        }
        throw new \RuntimeException('Gagal membuat nomor tiket.');
    }

    // ------------------------------------------------------------------ status (state machine)

    public function changeStatus(ServiceOrder $order, ServiceStatus $to, ?User $actor, ?string $note = null, bool $system = false): ServiceOrder
    {
        return DB::transaction(function () use ($order, $to, $actor, $note, $system) {
            $order = ServiceOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->current_status;

            if (! in_array($to, $from->allowedNext(), true)) {
                throw ValidationException::withMessages(['status' => "Perpindahan status dari \"{$from->label()}\" ke \"{$to->label()}\" tidak diizinkan."]);
            }
            if (! $system) {
                if (! $actor || ! in_array($actor->role, $to->settableBy(), true)) {
                    throw ValidationException::withMessages(['status' => 'Anda tidak berwenang menetapkan status tersebut.']);
                }
                if ($actor->role === Role::Technician && ! $this->isActivelyAssigned($order, $actor)) {
                    abort(403, 'Order ini tidak ditugaskan kepada Anda.');
                }
            }
            if ($from === ServiceStatus::WaitingApproval && $to === ServiceStatus::Repairing && ! $system) {
                throw ValidationException::withMessages(['status' => 'Perbaikan baru dapat dimulai setelah pelanggan menyetujui estimasi.']);
            }
            if ($to === ServiceStatus::WaitingApproval && ! $system) {
                throw ValidationException::withMessages(['status' => 'Status Menunggu Persetujuan otomatis terjadi saat estimasi dibuat.']);
            }
            if ($to === ServiceStatus::ReadyForPickup && $order->final_cost === null) {
                throw ValidationException::withMessages(['status' => 'Biaya final belum ditetapkan.']);
            }
            if ($to === ServiceStatus::PickedUp && $order->final_cost !== null && ! $order->isPaidOff()) {
                throw ValidationException::withMessages(['status' => 'Unit belum dapat diserahkan: tagihan belum lunas.']);
            }

            $order->current_status = $to;
            if ($to === ServiceStatus::Completed) {
                $order->completed_at = now();
                $order->assignments()->where('assignment_status', AssignmentStatus::Active->value)
                    ->update(['assignment_status' => AssignmentStatus::Completed->value]);
            }
            if ($to === ServiceStatus::PickedUp) {
                $order->picked_up_at = now();
            }
            $order->save();

            $this->history($order, $from, $to, $note, $actor);

            Notifier::to($order->customer->user, 'Status service diperbarui',
                "Tiket {$order->ticket_number}: {$to->label()}.", 'status', route('customer.tracking.show', $order));

            return $order;
        });
    }

    public function isActivelyAssigned(ServiceOrder $order, User $user): bool
    {
        $tech = $user->technician;

        return $tech && $order->assignments()->where('technician_id', $tech->id)
            ->where('assignment_status', AssignmentStatus::Active->value)->exists();
    }

    private function history(ServiceOrder $order, ?ServiceStatus $old, ServiceStatus $new, ?string $desc, ?User $by): void
    {
        ServiceStatusHistory::create([
            'service_order_id' => $order->id,
            'old_status' => $old,
            'new_status' => $new,
            'description' => $desc,
            'updated_by' => $by?->id,
        ]);
    }

    // ------------------------------------------------------------------ penugasan

    /**
     * Menugaskan teknisi. Bila order SUDAH punya teknisi aktif, ini berarti PENGGANTIAN:
     * diagnosis, estimasi, status, dan progres tetap utuh; teknisi baru hanya melanjutkan pekerjaannya.
     */
    public function assign(ServiceOrder $order, Technician $tech, User $admin, ?string $notes = null): ServiceAssignment
    {
        return DB::transaction(function () use ($order, $tech, $admin, $notes) {
            $order = ServiceOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->current_status === ServiceStatus::PendingConfirmation || in_array($order->current_status, [ServiceStatus::Completed, ServiceStatus::ReadyForPickup], true) || $order->current_status->isFinal()) {
                throw ValidationException::withMessages(['technician_id' => 'Teknisi tidak dapat ditugaskan pada status order saat ini.']);
            }

            $current = $order->assignments()->where('assignment_status', AssignmentStatus::Active->value)->with('technician.user')->first();

            if ($current && $current->technician_id === $tech->id) {
                throw ValidationException::withMessages(['technician_id' => 'Teknisi tersebut sudah menangani order ini.']);
            }

            $order->assignments()->where('assignment_status', AssignmentStatus::Active->value)
                ->update(['assignment_status' => AssignmentStatus::Replaced->value]);

            $assignment = $order->assignments()->create([
                'technician_id' => $tech->id,
                'assigned_by' => $admin->id,
                'assigned_at' => now(),
                'assignment_status' => AssignmentStatus::Active,
                'notes' => $notes,
            ]);

            if ($current) {
                // PENGGANTIAN: status tidak berubah, tetapi dicatat di riwayat (terlihat di tracking pelanggan)
                $old = $current->technician->user->name;
                $new = $tech->user->name;
                $this->history($order, $order->current_status, $order->current_status,
                    "Teknisi diganti dari {$old} ke {$new}. Diagnosis dan estimasi tetap berlaku; progres dilanjutkan oleh teknisi baru.", $admin);

                Notifier::to($current->technician->user, 'Tugas dialihkan', "Tiket {$order->ticket_number} dialihkan ke teknisi lain.", 'task', route('technician.tasks.show', $order));
                Notifier::to($tech->user, 'Tugas lanjutan', "Anda melanjutkan tiket {$order->ticket_number}. Diagnosis dan estimasi sebelumnya tetap berlaku.", 'task', route('technician.tasks.show', $order));
                Notifier::to($order->customer->user, 'Teknisi diganti', "Tiket {$order->ticket_number}: teknisi diganti ke {$new}. Estimasi dan progres tetap berlanjut.", 'status', route('customer.tracking.show', $order));
            } else {
                if ($order->current_status === ServiceStatus::Accepted) {
                    $this->changeStatus($order, ServiceStatus::WaitingInspection, $admin, "Ditugaskan ke teknisi {$tech->user->name}.", true);
                }
                Notifier::to($tech->user, 'Tugas baru', "Anda ditugaskan pada tiket {$order->ticket_number}.", 'task', route('technician.tasks.show', $order));
            }

            return $assignment;
        });
    }

    // ------------------------------------------------------------------ diagnosis & estimasi

    public function addDiagnostic(ServiceOrder $order, Technician $tech, array $data): ServiceDiagnostic
    {
        // diagnosis hanya diisi SEKALI per order (teknisi pengganti tidak mengisi ulang)
        if ($order->diagnostics()->exists()) {
            throw ValidationException::withMessages(['diagnosis' => 'Diagnosis untuk order ini sudah diisi dan tidak dapat diisi ulang.']);
        }

        if (! in_array($order->current_status, [ServiceStatus::Inspecting, ServiceStatus::Repairing, ServiceStatus::WaitingSparepart], true)) {
            throw ValidationException::withMessages(['diagnosis' => 'Diagnosis hanya dapat diisi saat status Sedang Diperiksa / Diperbaiki / Menunggu Sparepart.']);
        }

        return $order->diagnostics()->create([
            'technician_id' => $tech->id,
            'diagnosis' => $data['diagnosis'],
            'damage_level' => $data['damage_level'] ?? null,
            'recommended_action' => $data['recommended_action'] ?? null,
            'notes' => $data['notes'] ?? null,
            'diagnosed_at' => now(),
        ]);
    }

    public function createEstimate(ServiceOrder $order, array $data, User $actor): ServiceEstimate
    {
        return DB::transaction(function () use ($order, $data, $actor) {
            // diagnosis harus berasal dari order yang sama
            $diagnostic = $order->diagnostics()->whereKey($data['diagnostic_id'])->firstOrFail();

            $labor = bcadd((string) $data['labor_cost'], '0', 2);
            $parts = bcadd((string) ($data['parts_cost'] ?? 0), '0', 2);
            if (bccomp($labor, '0', 2) < 0 || bccomp($parts, '0', 2) < 0) {
                throw ValidationException::withMessages(['labor_cost' => 'Biaya tidak boleh negatif.']);
            }

            // Total SELALU dihitung server, bukan dari browser
            $estimate = $order->estimates()->create([
                'diagnostic_id' => $diagnostic->id,
                'labor_cost' => $labor,
                'parts_cost' => $parts,
                'total_estimate' => bcadd($labor, $parts, 2),
                'approval_status' => ApprovalStatus::Pending,
            ]);

            $this->changeStatus($order, ServiceStatus::WaitingApproval, $actor, 'Estimasi biaya disusun, menunggu persetujuan pelanggan.', true);

            Notifier::to($order->customer->user, 'Estimasi biaya menunggu persetujuan',
                "Tiket {$order->ticket_number}: total estimasi Rp ".number_format((float) $estimate->total_estimate, 0, ',', '.').'.', 'estimate', route('customer.tracking.show', $order));
            Notifier::toAdmins('Estimasi baru', "Tiket {$order->ticket_number} menunggu persetujuan pelanggan.", 'estimate', route('admin.service-orders.show', $order));

            return $estimate;
        });
    }

    /** $offlineBy: admin yang mencatat persetujuan langsung (pelanggan tanpa akun). */
    public function respondEstimate(ServiceEstimate $estimate, bool $approve, ?string $note, ?User $offlineBy = null): ServiceEstimate
    {
        return DB::transaction(function () use ($estimate, $approve, $note, $offlineBy) {
            $order = ServiceOrder::whereKey($estimate->service_order_id)->lockForUpdate()->firstOrFail();
            $estimate = ServiceEstimate::whereKey($estimate->id)->lockForUpdate()->firstOrFail();

            $latest = $order->estimates()->first();
            if ($estimate->approval_status !== ApprovalStatus::Pending || $latest?->id !== $estimate->id || $order->current_status !== ServiceStatus::WaitingApproval) {
                throw ValidationException::withMessages(['estimate' => 'Estimasi ini sudah tidak dapat direspons.']);
            }

            $estimate->update([
                'approval_status' => $approve ? ApprovalStatus::Approved : ApprovalStatus::Rejected,
                'customer_note' => $note,
                'approved_at' => now(),
            ]);

            $by = $offlineBy ? 'dicatat admin (persetujuan langsung)' : 'oleh pelanggan';

            if ($approve) {
                $order->update(['final_cost' => $estimate->total_estimate]);
                $this->changeStatus($order, ServiceStatus::Repairing, $offlineBy, "Estimasi disetujui {$by}. Perbaikan dimulai.", true);
            } else {
                $this->history($order, $order->current_status, $order->current_status, "Estimasi ditolak {$by}. Menunggu keputusan admin.", $offlineBy);
                Notifier::toAdmins('Estimasi ditolak', "Tiket {$order->ticket_number}: estimasi ditolak pelanggan.", 'estimate', route('admin.service-orders.show', $order));
            }

            $tech = $order->activeAssignment?->technician?->user;
            Notifier::to($tech, $approve ? 'Estimasi disetujui' : 'Estimasi ditolak', "Tiket {$order->ticket_number}.", 'estimate', route('technician.tasks.show', $order));

            return $estimate;
        });
    }

    public function setFinalCost(ServiceOrder $order, string $amount, User $admin, string $reason): ServiceOrder
    {
        if ($order->current_status->isFinal()) {
            throw ValidationException::withMessages(['final_cost' => 'Order sudah final.']);
        }
        if (bccomp($amount, '0', 2) < 0) {
            throw ValidationException::withMessages(['final_cost' => 'Biaya tidak boleh negatif.']);
        }
        $paid = $order->totalPaid();
        if (bccomp($amount, $paid, 2) < 0) {
            throw ValidationException::withMessages(['final_cost' => 'Biaya final tidak boleh lebih kecil dari pembayaran yang sudah diterima.']);
        }

        return DB::transaction(function () use ($order, $amount, $admin, $reason) {
            $old = $order->final_cost ?? '-';
            $order->update(['final_cost' => $amount]);
            $this->history($order, $order->current_status, $order->current_status,
                "Biaya final diubah admin: {$old} -> {$amount}. Alasan: {$reason}", $admin);

            return $order;
        });
    }
}
