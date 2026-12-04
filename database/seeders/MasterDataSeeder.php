<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ServiceType;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Laptop' => 'Notebook & ultrabook', 'Komputer' => 'PC desktop & all-in-one', 'Printer' => 'Inkjet, laser, dot matrix', 'TV' => 'LED / LCD / Smart TV', 'Monitor' => 'Monitor komputer', 'Audio' => 'Speaker, amplifier, headset'] as $n => $d) {
            Category::firstOrCreate(['name' => $n], ['description' => $d]);
        }
        // merek => kategori tempat merek itu dipakai (pelanggan hanya melihat merek sesuai kategori yang dipilih)
        $brandMap = [
            'Asus' => ['Laptop', 'Komputer', 'Monitor'], 'Acer' => ['Laptop', 'Komputer', 'Monitor'],
            'Lenovo' => ['Laptop', 'Komputer', 'Monitor'], 'HP' => ['Laptop', 'Komputer', 'Printer', 'Monitor'],
            'Dell' => ['Laptop', 'Komputer', 'Monitor'], 'Epson' => ['Printer'], 'Canon' => ['Printer'],
            'Samsung' => ['TV', 'Monitor'], 'LG' => ['TV', 'Monitor', 'Audio'], 'Sony' => ['TV', 'Audio'],
        ];
        foreach ($brandMap as $name => $cats) {
            $brand = Brand::firstOrCreate(['name' => $name]);
            $brand->categories()->syncWithoutDetaching(Category::whereIn('name', $cats)->pluck('id')->all());
        }
        foreach ([
            ['Diagnosis & Pengecekan', 50000], ['Perbaikan Hardware', 150000], ['Instal Ulang OS / Software', 100000],
            ['Penggantian Sparepart', 200000], ['Pembersihan & Maintenance', 75000], ['Service Panel / Layar', 300000],
        ] as [$n, $p]) {
            ServiceType::firstOrCreate(['name' => $n], ['base_price' => $p, 'description' => $n]);
        }
    }
}
