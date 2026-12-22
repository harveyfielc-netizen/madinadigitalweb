<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogExpansionSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            // Digital printing sizes and material options
            ['Digital Printing','Print A0','print-a0','Cetak ukuran A0. Pilihan bahan: kalkir, photo paper, albatros, poster albatros, HVS hitam & putih, dan HVS warna.'],
            ['Digital Printing','Print A1','print-a1','Cetak ukuran A1. Pilihan bahan: poster albatros, HVS hitam & putih, HVS warna, kalkir, Art Paper 150 GSM, Art Paper 260 GSM, dan poster photo paper.'],
            ['Digital Printing','Print A2','print-a2','Cetak ukuran A2. Pilihan bahan: HVS hitam & putih, HVS warna, poster albatros, Art Paper 150 GSM, Art Paper 250 GSM, dan poster photo paper.'],
            ['Digital Printing','Print A3+','print-a3-plus','Cetak ukuran A3+. Pilihan bahan: HVS warna, HVS hitam & putih, Art Carton 310/260/210 GSM, Art Paper 120/150 GSM, kalkir, linen, jasmine, concorde, dan blueswhite.'],
            ['Digital Printing','Print A4','print-a4','Cetak ukuran A4. Pilihan bahan: HVS hitam & putih, HVS warna, kalkir, dan inkjet 100 warna.'],

            // Stickers
            ['Cetak Stiker','Stiker A3+','stiker-a3-plus','Cetak stiker ukuran A3+ untuk label, branding, dan kebutuhan promosi.'],
            ['Cetak Stiker','Print UV DTF','print-uv-dtf','Cetak UV DTF untuk media promosi dan dekorasi permukaan benda. Spesifikasi mengikuti kebutuhan.'],
            ['Cetak Stiker','Stiker Meteran','stiker-meteran','Cetak stiker berdasarkan ukuran meteran. Bahan dan finishing dikonfirmasi admin.'],
            ['Cetak Stiker','Stiker Label Kemasan','stiker-label-kemasan','Stiker label untuk botol, pouch, toples, dus, dan kemasan produk.'],
            ['Cetak Stiker','Stiker Label Offset','stiker-label-offset','Cetak stiker label metode offset untuk kebutuhan jumlah banyak.'],

            // Promotional media
            ['Media Promosi','Brosur / Flyer','brosur-flyer','Cetak brosur dan flyer dengan pilihan ukuran, bahan, dan finishing.'],
            ['Media Promosi','X Banner','x-banner','Media promosi X banner lengkap dengan pilihan ukuran dan bahan.'],
            ['Media Promosi','Y Banner','y-banner','Media promosi Y banner dengan rangka dan cetakan.'],
            ['Media Promosi','Roll Banner','roll-banner','Roll banner untuk promosi toko, kantor, pameran, dan event.'],
            ['Media Promosi','Backdrop / Backwall','backdrop-backwall','Backdrop dan backwall custom untuk acara, pameran, dan dokumentasi.'],
            ['Media Promosi','Tent Card Akrilik','tent-card-akrilik','Tent card berbahan akrilik untuk meja kasir, restoran, dan event.'],
            ['Media Promosi','Wobbler','wobbler','Wobbler display untuk rak dan promosi produk.'],
            ['Media Promosi','Pop Up Table','pop-up-table','Media display pop up table untuk pameran dan promosi.'],
            ['Media Promosi','Event Desk','event-desk','Meja promosi custom untuk event dan pameran.'],
            ['Media Promosi','Human Standee','human-standee','Standee berbentuk manusia atau karakter untuk promosi dan event.'],
            ['Media Promosi','Tripod Banner','tripod-banner','Banner dengan penyangga tripod untuk kebutuhan promosi.'],
            ['Media Promosi','Umbul-Umbul','umbul-umbul','Cetak umbul-umbul untuk promosi, acara, dan kegiatan luar ruang.'],

            // Calendars
            ['Kalender','Kalender Dinding Spiral','kalender-dinding-spiral','Kalender dinding dengan jilid spiral. Ukuran dan jumlah lembar dapat disesuaikan.'],
            ['Kalender','Kalender Dinding Klepseng','kalender-dinding-klepseng','Kalender dinding model klepseng. Ukuran dan finishing dikonfirmasi admin.'],
            ['Kalender','Kalender Meja 15 x 21 cm','kalender-meja-15x21','Kalender meja ukuran 15 x 21 cm.'],
            ['Kalender','Kalender 17 x 24 cm','kalender-17x24','Kalender ukuran 17 x 24 cm.'],

            // Office stationery
            ['Office Stationery','ID Card','id-card','ID card custom untuk instansi, sekolah, komunitas, dan perusahaan.'],
            ['Office Stationery','Kartu Nama','kartu-nama','Cetak kartu nama custom untuk kebutuhan personal dan bisnis.'],
            ['Office Stationery','Stempel','stempel','Stempel custom dengan pilihan bentuk dan ukuran.'],
            ['Office Stationery','Amplop','amplop','Cetak amplop custom dengan identitas perusahaan atau instansi.'],
            ['Office Stationery','Lanyard','lanyard','Lanyard custom untuk ID card, event, dan perusahaan.'],
            ['Office Stationery','Kop Surat A4','kop-surat-a4','Cetak kop surat ukuran A4.'],
            ['Office Stationery','Map','map','Map dokumen custom untuk kantor, sekolah, dan instansi.'],
            ['Office Stationery','Pulpen Ballpoint','pulpen-ballpoint','Pulpen ballpoint custom untuk souvenir dan promosi.'],

            // Packaging
            ['Cetak Kemasan','Paper Bag','paper-bag','Paper bag custom untuk kemasan dan branding usaha.'],
            ['Cetak Kemasan','Tas Spunbond','tas-spunbond','Tas spunbond custom untuk seminar, belanja, dan event.'],
            ['Cetak Kemasan','Kotak Nasi','kotak-nasi','Kotak nasi custom untuk katering, acara, dan usaha kuliner.'],

            // Merchandise
            ['Merchandise','Gantungan Kunci','gantungan-kunci','Gantungan kunci custom untuk souvenir dan promosi.'],
            ['Merchandise','Pin Peniti','pin-peniti','Pin peniti custom untuk komunitas, acara, dan promosi.'],
            ['Merchandise','Mug','mug','Mug custom untuk hadiah, souvenir, dan promosi.'],
            ['Merchandise','Kipas Promosi','kipas-promosi','Kipas promosi custom untuk event dan kampanye produk.'],
            ['Merchandise','Jam Dinding','jam-dinding','Jam dinding custom untuk souvenir dan media promosi.'],
            ['Merchandise','Korek Api Custom','korek-api-custom','Korek api custom dengan identitas atau desain pilihan.'],
            ['Merchandise','Mini Stand Akrilik','mini-stand-akrilik','Mini stand akrilik custom untuk display produk dan informasi.'],
            ['Merchandise','Goodie Bag / Tote Bag','goodie-bag-totebag','Goodie bag dan tote bag custom untuk event dan branding.'],

            // Apparel
            ['Apparel','Kaos Sablon','kaos-sablon','Kaos sablon custom dengan pilihan bahan, ukuran, warna, dan teknik cetak.'],
            ['Apparel','Kaos Polo','kaos-polo','Kaos polo custom untuk seragam dan kebutuhan perusahaan.'],
            ['Apparel','Sweater','sweater','Sweater custom untuk komunitas, kantor, dan merchandise.'],
            ['Apparel','Jersey','jersey','Jersey custom untuk tim olahraga, komunitas, dan event.'],
        ];

        foreach ($products as [$category, $name, $slug, $description]) {
            Product::firstOrCreate(
                ['slug' => $slug],
                [
                    'category' => $category,
                    'name' => $name,
                    'short_description' => Str::limit($description, 250),
                    'description' => $description.' Harga mengikuti ukuran, bahan, jumlah, dan finishing. Admin akan mengonfirmasi total sebelum pembayaran.',
                    'price' => 0,
                    'unit' => 'pcs',
                    'is_active' => true,
                    'is_featured' => false,
                    'lead_time_days' => 1,
                ]
            );
        }
    }
}
