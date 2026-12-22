<?php

return [
    // Sesuaikan faktor dan biaya tambahan ini dengan HPP MDN Printing.
    // Faktor 1.00 = tidak ada perubahan dari harga dasar produk.
    'materials' => [
        'Standar' => 1.00,
        'Vinyl' => 1.00,
        'Flexi' => 1.00,
        'Bontak' => 1.00,
        'Art Paper' => 1.00,
    ],
    // Biaya finishing ditambahkan per unit hasil kalkulasi.
    'finishings' => [
        'Tanpa finishing' => 0,
        'Laminasi glossy' => 0,
        'Laminasi doff' => 0,
        'Cutting' => 0,
        'Mata ayam' => 0,
    ],
    'max_upload_mb' => 50,
    // Urutan kategori di beranda, menu, dan footer.
    'category_order' => ['Digital Print', 'Cetak Sticker', 'Media Promosi', 'Kalender', 'Office Stationery', 'Cetak Buku', 'Cetak Kemasan', 'Merchandise', 'Kaos Sablon', 'Jasa'],
];
