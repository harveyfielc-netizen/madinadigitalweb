@extends('layouts.app')
@section('title','MDN Printing | Digital Printing & Custom Printing')
@section('content')
@php
$slides = [
    ['img' => asset('images/banners/slide-1.svg'), 'title' => 'Cetak Stiker & Label', 'text' => 'Harga grosir bertingkat, mulai dari satuan.', 'url' => route('products.index', ['kategori' => 'Cetak Sticker'])],
    ['img' => asset('images/banners/slide-2.svg'), 'title' => 'Banner & Media Promosi', 'text' => 'Spanduk, roll banner, dan perlengkapan event.', 'url' => route('products.index', ['kategori' => 'Media Promosi'])],
    ['img' => asset('images/banners/slide-3.svg'), 'title' => 'Merchandise & Kaos Custom', 'text' => 'Mug, kaos, hoodie, dan souvenir dengan desain Anda.', 'url' => route('products.index', ['kategori' => 'Merchandise'])],
    ['img' => asset('images/banners/slide-4.svg'), 'title' => 'Pesan Online, Kirim ke Seluruh Indonesia', 'text' => 'Atur spesifikasi, unggah desain, kami yang cetak.', 'url' => route('how-to-order')],
];
@endphp
<section class="bc-hero">
    <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="bc-dots carousel-indicators">
            @foreach($slides as $i => $s)<button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>@endforeach
        </div>
        <div class="carousel-inner">
            @foreach($slides as $i => $s)
                <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                    <div class="bc-slide" style="background: url('{{ $s['img'] }}') center/cover no-repeat">
                        <div class="bc-slide-text">
                            <h2>{{ $s['title'] }}</h2>
                            <p>{{ $s['text'] }}</p>
                            <a class="bc-pill" href="{{ $s['url'] }}">Lihat Detail</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <button class="bc-arrow bc-arrow-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev" aria-label="Sebelumnya"><x-icon name="chevron-left" :size="20" /></button>
        <button class="bc-arrow bc-arrow-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next" aria-label="Berikutnya"><x-icon name="chevron-right" :size="20" /></button>
    </div>
</section>

@forelse($categorySections as $category => $items)
    <section class="bc-section">
        <div class="bc-sec-head">
            <h2 class="bc-title">{{ $category }}</h2>
            <a class="bc-more" href="{{ route('products.index', ['kategori' => $category]) }}">Lihat semua →</a>
        </div>
        <div class="bc-row">
            @foreach($items as $product)@include('partials.product-card', ['product' => $product])@endforeach
        </div>
    </section>
@empty
    <section class="bc-section"><div class="empty-state">Produk akan segera tersedia.</div></section>
@endforelse
@endsection
