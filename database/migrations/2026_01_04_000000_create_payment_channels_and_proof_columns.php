<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Metode pembayaran yang diatur admin (rekening bank, e-wallet, QRIS, bayar di toko)
        Schema::create('payment_channels', function (Blueprint $t) {
            $t->id();
            $t->string('type', 12)->index();               // bank | ewallet | qris | cash
            $t->string('name', 60);
            $t->string('account_name', 100)->nullable();
            $t->string('account_number', 40)->nullable();
            $t->string('qr_path')->nullable();
            $t->text('instructions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->foreignId('payment_channel_id')->nullable()->after('payment_method')->constrained('payment_channels')->nullOnDelete();
            $t->string('proof_path')->nullable();
            $t->string('proof_hash', 64)->nullable()->index();   // SHA-256 file asli: cegah bukti yang sama dipakai dua kali
            $t->string('sender_name', 100)->nullable();
            $t->timestamp('transfer_at')->nullable();
            $t->text('reject_reason')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
        });

        DB::table('payment_channels')->insert([
            'type' => 'cash', 'name' => 'Bayar Langsung di Toko', 'is_active' => true, 'sort_order' => 99,
            'instructions' => 'Datang ke toko kami dan sebutkan nomor tiket Anda kepada kasir. Pembayaran tunai dicatat langsung oleh admin. (Admin dapat mengubah teks ini: alamat & jam buka.)',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->dropConstrainedForeignId('payment_channel_id');
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['proof_path', 'proof_hash', 'sender_name', 'transfer_at', 'reject_reason', 'reviewed_at']);
        });
        Schema::dropIfExists('payment_channels');
    }
};
