<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_channels', function (Blueprint $t) {
            $t->text('qris_payload')->nullable()->after('qr_path');
        });
    }

    public function down(): void
    {
        Schema::table('payment_channels', function (Blueprint $t) {
            $t->dropColumn('qris_payload');
        });
    }
};