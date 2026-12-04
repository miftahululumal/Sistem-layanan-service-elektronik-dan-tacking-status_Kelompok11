<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('device_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->string('channel', 10)->index();                 // online|offline
            $table->text('complaint');
            $table->timestamp('received_at')->nullable();
            $table->string('current_status', 40)->index();
            $table->decimal('final_cost', 12, 2)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('service_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('technician_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->string('assignment_status', 30)->default('active'); // active|replaced|completed|cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('service_diagnostics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('technician_id')->constrained()->restrictOnDelete();
            $table->text('diagnosis');
            $table->string('damage_level', 50)->nullable();
            $table->text('recommended_action')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('diagnosed_at');
            $table->timestamps();
        });

        Schema::create('service_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('diagnostic_id')->constrained('service_diagnostics')->restrictOnDelete();
            $table->decimal('labor_cost', 12, 2);
            $table->decimal('parts_cost', 12, 2)->default(0);
            $table->decimal('total_estimate', 12, 2);
            $table->string('approval_status', 30)->default('pending');  // pending|approved|rejected
            $table->text('customer_note')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('service_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('description')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');                            // append-only
        });

        Schema::create('service_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('image_path');
            $table->string('image_type', 40);                           // before|diagnosis|progress|after|other
            $table->string('caption')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->restrictOnDelete();
            $table->string('payment_code', 40)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 20);                       // cash|transfer
            $table->string('payment_status', 20)->index();              // pending|paid|failed
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('message');
            $table->string('type', 40);
            $table->string('url')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');
        });

        // Constraint integritas tambahan (MySQL 8.0.16+ / MariaDB 10.2+)
        if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE payments ADD CONSTRAINT chk_payments_amount CHECK (amount > 0)');
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)');
            DB::statement('ALTER TABLE service_estimates ADD CONSTRAINT chk_estimates_cost CHECK (labor_cost >= 0 AND parts_cost >= 0 AND total_estimate >= 0)');
            DB::statement('ALTER TABLE service_orders ADD CONSTRAINT chk_orders_final_cost CHECK (final_cost IS NULL OR final_cost >= 0)');
        }
    }

    public function down(): void
    {
        foreach (['notifications', 'reviews', 'payments', 'service_images', 'service_status_histories', 'service_estimates', 'service_diagnostics', 'service_assignments', 'service_orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
