<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::unguarded(function () {
            User::updateOrCreate(
                ['email' => 'admin@mdnprinting.test'],
                ['name' => 'Admin MDN', 'password' => Hash::make('password'), 'is_admin' => true, 'role' => 'owner']
            );
        });

        $products = [
            ['category'=>'Cetak Stiker','name'=>'Stiker Bontak A3+','slug'=>'stiker-bontak-a3-plus','short_description'=>'Cetak stiker bontak full color ukuran A3+.','description'=>'Stiker bontak untuk label produk, promosi, dan kebutuhan usaha. Harga contoh, silakan sesuaikan.','price'=>4500,'unit'=>'lembar','price_tiers'=>[['min'=>1,'max'=>10,'price'=>4500],['min'=>11,'max'=>49,'price'=>4000],['min'=>50,'max'=>99,'price'=>3500],['min'=>100,'max'=>null,'price'=>3000]],'is_featured'=>true],
            ['category'=>'Cetak Stiker','name'=>'Stiker Vinyl A3+','slug'=>'stiker-vinyl-a3-plus','short_description'=>'Stiker vinyl untuk kebutuhan indoor dan outdoor.','description'=>'Material vinyl dengan pilihan finishing sesuai kebutuhan.','price'=>8000,'unit'=>'lembar','price_tiers'=>[['min'=>1,'max'=>10,'price'=>8000,'days'=>1],['min'=>11,'max'=>49,'price'=>7500,'days'=>1],['min'=>50,'max'=>99,'price'=>7000,'days'=>1],['min'=>100,'max'=>999,'price'=>6500,'days'=>2],['min'=>1000,'max'=>null,'price'=>6000,'days'=>2]],'is_featured'=>true],
            ['category'=>'Digital Printing','name'=>'Print A3+ Full Color','slug'=>'print-a3-plus-full-color','short_description'=>'Cetak digital full color satu sisi.','description'=>'Cetak dokumen dan materi promosi ukuran A3+.','price'=>5000,'unit'=>'lembar','price_tiers'=>[['min'=>1,'max'=>10,'price'=>5000],['min'=>11,'max'=>49,'price'=>4500],['min'=>50,'max'=>null,'price'=>4000]],'is_featured'=>true],
            ['category'=>'Media Promosi','name'=>'Banner & Spanduk','slug'=>'banner-spanduk','short_description'=>'Cetak banner dan spanduk sesuai ukuran.','description'=>'Harga akhir mengikuti ukuran, bahan, dan finishing.','price'=>25000,'unit'=>'m²','is_featured'=>true],
            ['category'=>'Merchandise','name'=>'Mug Custom','slug'=>'mug-custom','short_description'=>'Mug custom untuk souvenir dan promosi.','description'=>'Mug custom dengan desain pilihan pelanggan.','price'=>20000,'unit'=>'pcs','is_featured'=>false],
            ['category'=>'Apparel','name'=>'Kaos Custom DTF','slug'=>'kaos-custom-dtf','short_description'=>'Kaos custom dengan cetak DTF.','description'=>'Harga akhir mengikuti ukuran kaos, bahan, dan area cetak.','price'=>65000,'unit'=>'pcs','is_featured'=>false],
            ['category'=>'Office Stationery','name'=>'ID Card Custom','slug'=>'id-card-custom','short_description'=>'ID card custom untuk instansi dan perusahaan.','description'=>'Dapat dipesan satuan maupun jumlah banyak.','price'=>12000,'unit'=>'pcs','is_featured'=>false],
            ['category'=>'Cetak Kemasan','name'=>'Paper Bag Custom','slug'=>'paper-bag-custom','short_description'=>'Paper bag custom untuk branding usaha.','description'=>'Ukuran, bahan, dan finishing dapat dikonsultasikan.','price'=>5000,'unit'=>'pcs','is_featured'=>false],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(['slug' => $product['slug']], $product + ['is_active' => true]);
        }

        $this->call(DemoUsersSeeder::class);
        $this->call(BikinCetakCatalogSeeder::class);
    }
}
