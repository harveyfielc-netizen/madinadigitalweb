<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'MDN Printing melayani digital printing dan custom printing untuk UMKM, instansi, dan perusahaan.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="MDN Printing">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'MDN Printing | Solusi Cetak Anda')">
    <meta property="og:description" content="@yield('meta_description', 'MDN Printing melayani digital printing dan custom printing untuk UMKM, instansi, dan perusahaan.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/banners/slide-1.svg'))">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'MDN Printing | Solusi Cetak Anda')">
    <meta name="twitter:description" content="@yield('meta_description', 'MDN Printing melayani digital printing dan custom printing untuk UMKM, instansi, dan perusahaan.')">
    <meta name="twitter:image" content="@yield('og_image', asset('images/banners/slide-1.svg'))">
    <title>@yield('title', 'MDN Printing | Solusi Cetak Anda')</title>
    <script>try{if(localStorage.getItem('mdn-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');document.documentElement.setAttribute('data-bs-theme','dark')}}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/mdn.css') }}" rel="stylesheet">
    <link href="{{ asset('css/front.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="has-bottom-nav">
<header class="bc-header">
    <div class="bc-header-in">
        <a class="bc-brand" href="{{ route('home') }}"><span class="mark">MDN</span><span>MDN Printing</span></a>

        <div class="bc-center">
            <nav class="bc-nav">
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">Tentang Kami</a>
                <a href="{{ route('how-to-order') }}" class="{{ request()->routeIs('how-to-order') ? 'active' : '' }}">Cara Pemesanan</a>
                <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">Kontak</a>
                <a href="{{ route('orders.track') }}" class="{{ request()->routeIs('orders.track*') ? 'active' : '' }}">Cek Pesanan</a>
            </nav>
            <button class="bc-icon-btn" type="button" aria-label="Cari produk" onclick="document.getElementById('bcSearch').classList.toggle('is-open');document.getElementById('bcQ').focus()"><x-icon name="search" :size="20" /></button>
        </div>

        <div class="bc-actions">
            <a class="bc-cart" href="{{ route('cart.index') }}" aria-label="Keranjang"><x-icon name="bag" :size="20" />@if($cartCount > 0)<em>{{ $cartCount }}</em>@endif</a>
            @auth
                @if(auth()->user()->isStaff())
                    <a class="bc-signin" href="{{ route('admin.dashboard') }}"><x-icon name="user" :size="18" /><span>Dashboard</span></a>
                @else
                    <a class="bc-signin" href="{{ route('account.profile') }}"><x-icon name="user" :size="18" /><span>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}</span></a>
                @endif
                <form action="{{ route('logout') }}" method="POST" class="bc-logout">@csrf<button type="submit">Keluar</button></form>
            @else
                <a class="bc-signin" href="{{ route('login') }}"><x-icon name="log-in" :size="18" /><span>Masuk</span></a>
            @endauth
            <button class="bc-theme" type="button" aria-label="Ganti tema" onclick="(function(){var d=document.documentElement,dark=d.getAttribute('data-theme')!=='dark';d.setAttribute('data-theme',dark?'dark':'light');d.setAttribute('data-bs-theme',dark?'dark':'light');try{localStorage.setItem('mdn-theme',dark?'dark':'light')}catch(e){}})()"><span class="ico-moon"><x-icon name="moon" :size="24" /></span><span class="ico-sun"><x-icon name="sun" :size="24" /></span></button>
        </div>
    </div>

    <div class="bc-searchbar" id="bcSearch">
        <form action="{{ route('products.index') }}" method="GET" role="search">
            <input id="bcQ" type="search" name="q" value="{{ request('q') }}" placeholder="Cari produk cetak..." aria-label="Cari produk" autocomplete="off">
            <button type="submit">Cari</button>
        </form>
    </div>

    @if(request()->routeIs('home', 'products.index'))
        <div class="bc-catbar"><div class="bc-catbar-in">
            @foreach($menuCategories as $category => $items)
                <a href="{{ route('products.index', ['kategori' => $category]) }}" class="{{ request('kategori') === $category ? 'active' : '' }}">{{ $category }}</a>
            @endforeach
        </div></div>
    @endif
</header>

<main>
    @if(session('success'))<div class="container flash-wrap"><div class="alert alert-success">{{ session('success') }}</div></div>@endif
    @if(session('error'))<div class="container flash-wrap"><div class="alert alert-warning">{{ session('error') }}</div></div>@endif
    @yield('content')
</main>

<footer class="bc-footer">
    <div class="bc-footer-in">
        <div class="bc-footer-groups">
            @foreach($menuCategories as $category => $items)
                <div class="bc-fgroup">
                    <h4><a href="{{ route('products.index', ['kategori' => $category]) }}">{{ $category }}</a></h4>
                    <div class="bc-flinks">@foreach($items as $item)<a href="{{ route('products.show', $item->slug) }}">{{ $item->name }}</a>@endforeach</div>
                </div>
            @endforeach
        </div>
        <div class="bc-footer-meta">
            <div>
                <h4>Hubungi Kami</h4>
                <p><a href="https://wa.me/6285196178275">WhatsApp: 851-9617-8275</a></p>
                <p><a href="mailto:mdnprinting51@gmail.com">mdnprinting51@gmail.com</a></p>
                <p>Pasuruan, Jawa Timur · Layanan online</p>
            </div>
            <div>
                <h4>Cek Status Pesanan</h4>
                <p>Masukkan kode transaksi dan email saat checkout untuk melihat status pesanan.</p>
                <form class="bc-track" action="{{ route('orders.track.submit') }}" method="POST">@csrf<input name="kode" placeholder="Kode transaksi" aria-label="Kode transaksi" required><input type="email" name="email" placeholder="Email checkout" aria-label="Email saat checkout" required><button type="submit" aria-label="Cari pesanan">→</button></form>
            </div>
            <div>
                <h4>Pengiriman</h4>
                <p>Pengiriman ke seluruh Indonesia dengan ekspedisi pilihan.</p>
            </div>
        </div>
    </div>
    <div class="bc-footer-bottom"><span>© {{ date('Y') }} MDN PRINTING - Percetakan Online</span><span><a href="{{ route('admin.login') }}">Admin</a></span></div>
</footer>

<a class="bc-fab bc-fab-left" href="{{ route('orders.track') }}" aria-label="Cek pesanan"><x-icon name="box" :size="22" /></a>
<button class="bc-fab bc-fab-right" type="button" data-bs-toggle="modal" data-bs-target="#contactModal" aria-label="Chat"><x-icon name="chat" :size="22" /></button>

<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content contact-modal">
            <div class="modal-header"><h5 class="modal-title" id="contactModalLabel">Hubungi Kami</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p class="muted small">Pilih layanan bantuan untuk terhubung dengan tim kami.</p>
                <a class="contact-option" href="https://wa.me/6285196178275?text={{ rawurlencode('Halo MDN Printing, saya ingin bertanya terkait layanan cetak.') }}" target="_blank" rel="noopener"><b>CS Layanan Cetak</b><span>Fast response (08.00 - 17.00)</span></a>
                <a class="contact-option" href="https://wa.me/6282245474333?text={{ rawurlencode('Halo MDN Printing, saya ingin konfirmasi pesanan atau pengiriman.') }}" target="_blank" rel="noopener"><b>CS Komplain &amp; Pengiriman</b><span>Bantuan status &amp; pengiriman</span></a>
                <a class="contact-option" href="mailto:mdnprinting51@gmail.com"><b>Email Support</b><span>mdnprinting51@gmail.com</span></a>
            </div>
        </div>
    </div>
</div>

<nav class="bottom-nav" aria-label="Navigasi utama">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><x-icon name="home" :size="20" /><span>Home</span></a>
    <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}"><x-icon name="grid" :size="20" /><span>Kategori</span></a>
    <a href="{{ route('cart.index') }}" class="{{ request()->routeIs('cart.*', 'checkout.*', 'orders.*', 'account.*') ? 'active' : '' }}"><x-icon name="receipt" :size="20" /><span>Transaksi</span></a>
    <button type="button" data-bs-toggle="modal" data-bs-target="#contactModal"><x-icon name="chat" :size="20" /><span>Chat</span></button>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body></html>
