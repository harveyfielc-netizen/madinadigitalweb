@extends('layouts.app')
@section('title','Cara Pemesanan | MDN Printing')
@section('content')
<section class="bc-section">
    <h1 class="bc-title">Cara Pemesanan</h1>
    <div class="bc-steps">
        <article><span>01</span><h3>Buat akun &amp; verifikasi email</h3><p>Verifikasi email dan lengkapi nomor WhatsApp serta alamat. Anda tetap bisa menjelajahi produk dan mengisi keranjang sebelum masuk.</p></article>
        <article><span>02</span><h3>Pilih produk &amp; desain</h3><p>Atur bahan, ukuran, finishing, SLA pengerjaan, dan jumlah. Harga grosir tampil otomatis, lalu unggah file atau link desain.</p></article>
        <article><span>03</span><h3>Keranjang &amp; checkout</h3><p>Periksa ringkasan di keranjang, pilih metode pengiriman (Ambil di Toko atau Ekspedisi), lalu buat pesanan.</p></article>
        <article><span>04</span><h3>Bayar &amp; pantau</h3><p>Selesaikan pembayaran dalam 1×24 jam setelah total final tampil. Pantau status pesanan dari akun dan pemberitahuan email.</p></article>
    </div>
    <p class="muted mt-4">Pantau status pesanan kapan saja lewat menu <a class="text-link" href="{{ route('orders.track') }}">Cek Pesanan</a> atau halaman Pesanan Saya.</p>
</section>
@endsection
