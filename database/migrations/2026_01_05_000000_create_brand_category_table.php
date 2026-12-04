<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu merek bisa berlaku untuk beberapa kategori (mis. HP: Laptop, Komputer, Printer)
        Schema::create('brand_category', function (Blueprint $t) {
            $t->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->primary(['brand_id', 'category_id']);
        });

        // Isi awal untuk merek & kategori bawaan (yang dibuat manual oleh admin diatur lewat menu Merek)
        $map = [
            'Asus' => ['Laptop', 'Komputer', 'Monitor'], 'Acer' => ['Laptop', 'Komputer', 'Monitor'],
            'Lenovo' => ['Laptop', 'Komputer', 'Monitor'], 'HP' => ['Laptop', 'Komputer', 'Printer', 'Monitor'],
            'Dell' => ['Laptop', 'Komputer', 'Monitor'], 'Epson' => ['Printer'], 'Canon' => ['Printer'],
            'Samsung' => ['TV', 'Monitor'], 'LG' => ['TV', 'Monitor', 'Audio'], 'Sony' => ['TV', 'Audio'],
        ];
        foreach ($map as $brand => $cats) {
            $bid = DB::table('brands')->where('name', $brand)->value('id');
            if (! $bid) {
                continue;
            }
            foreach ($cats as $cat) {
                $cid = DB::table('categories')->where('name', $cat)->value('id');
                if ($cid) {
                    DB::table('brand_category')->insertOrIgnore(['brand_id' => $bid, 'category_id' => $cid]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_category');
    }
};
