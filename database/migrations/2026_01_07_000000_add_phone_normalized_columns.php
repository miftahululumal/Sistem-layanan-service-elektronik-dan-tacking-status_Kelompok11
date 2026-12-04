<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['customers', 'technicians'] as $table) {
            if (! Schema::hasColumn($table, 'phone_normalized')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('phone_normalized', 30)->nullable()->index();
                });
            }

            DB::table($table)->select('id', 'phone')->orderBy('id')->each(function ($row) use ($table) {
                DB::table($table)->where('id', $row->id)
                    ->update(['phone_normalized' => Phone::normalize($row->phone)]);
            });
        }
    }

    public function down(): void
    {
        foreach (['customers', 'technicians'] as $table) {
            if (Schema::hasColumn($table, 'phone_normalized')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn('phone_normalized'));
            }
        }
    }
};