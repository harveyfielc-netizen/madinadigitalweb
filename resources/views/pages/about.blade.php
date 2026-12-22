@extends('layouts.app')
@section('title','Tentang Kami | MDN Printing')
@section('content')
<section class="page-heading"><div class="container"><div class="breadcrumb-line"><a href="{{ route('home') }}">Beranda</a><span>/</span><span>Tentang Kami</span></div><h1>Tentang Kami</h1></div></section>
<section class="about-section"><div class="container about-layout">
 <article class="about-copy">
  <p><strong>MDN Printing</strong> adalah layanan percetakan dan digital printing yang membantu kebutuhan cetak personal, pelaku UMKM, instansi, hingga perusahaan. Kami hadir sebagai mitra untuk kebutuhan promosi, identitas produk, perlengkapan usaha, dan berbagai kebutuhan cetak custom.</p>
  <p>Berangkat dari kebutuhan pelanggan yang menginginkan proses cetak lebih praktis dan pilihan produk yang beragam, MDN Printing menyediakan layanan mulai dari stiker label, banner dan spanduk, media promosi, kemasan, stationery, hingga merchandise. Pelanggan dapat berkonsultasi mengenai bahan, ukuran, finishing, dan jumlah pesanan sebelum produksi dilakukan.</p>
  <h2>Komitmen Layanan Kami:</h2>
  <div class="commitment-list">
   <div class="commitment-item"><b>01</b><div><h3>Lebih Terjangkau</h3><p>Kami berupaya menyediakan pilihan harga yang kompetitif dan transparan sesuai spesifikasi serta jumlah pesanan.</p></div></div>
   <div class="commitment-item"><b>02</b><div><h3>Lebih Mudah</h3><p>Pelanggan dapat berkonsultasi dan memesan kebutuhan cetak secara praktis, tanpa harus bingung menentukan bahan dan spesifikasi.</p></div></div>
   <div class="commitment-item"><b>03</b><div><h3>Proses Terarah</h3><p>Setiap pesanan dikelola melalui alur konfirmasi, persiapan file, produksi, dan pemeriksaan sesuai kesepakatan.</p></div></div>
   <div class="commitment-item"><b>04</b><div><h3>Memperhatikan Kualitas</h3><p>Kami memperhatikan material, ketepatan spesifikasi, dan pemeriksaan hasil cetak sebelum pesanan diserahkan.</p></div></div>
  </div>
  <h2>Melayani Berbagai Wilayah</h2>
  <p>MDN Printing berlokasi di Pasuruan, Jawa Timur. Kami melayani pelanggan lokal maupun pemesanan jarak jauh sesuai jenis produk, kapasitas produksi, dan pilihan pengiriman yang tersedia. Produk tertentu dapat dikirim ke berbagai wilayah Indonesia.</p>
  <h2>Mitra Cetak untuk Berbagai Kebutuhan</h2>
  <p>Mulai dari UMKM yang membutuhkan stiker label dan kemasan, instansi yang memerlukan media informasi, hingga perusahaan yang membutuhkan materi promosi dan perlengkapan operasional, kami siap membantu menyiapkan kebutuhan cetak Anda.</p>
  <div class="about-closing">Percayakan kebutuhan cetak Anda kepada MDN Printing. <strong>Kami siap membantu mewujudkan ide dan kebutuhan cetak Anda.</strong></div>
 </article>
 <aside class="about-sidebar"><div class="aside-dark"><span>✦</span><h3>Satu Mitra untuk Banyak Kebutuhan</h3><p>Solusi digital printing dan custom printing untuk usaha, acara, maupun kebutuhan personal.</p><a href="{{ route('products.index') }}">Jelajahi produk →</a></div><div class="aside-box"><h3>Produk Kami</h3><ul><li>Stiker & label produk</li><li>Banner & spanduk</li><li>Kemasan & packaging</li><li>Brosur & media promosi</li><li>Nota & invoice</li><li>Mug & tumbler custom</li><li>Kaos & cetak DTF</li></ul></div><div class="aside-cta"><h3>Butuh konsultasi?</h3><p>Diskusikan kebutuhan bahan, ukuran, dan jumlah pesanan Anda.</p><a class="btn-primary" href="{{ route('contact') }}">Hubungi Kami</a></div></aside>
</div></section>
@endsection
