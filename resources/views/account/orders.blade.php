@extends('layouts.app')
@section('title','Pesanan Saya | MDN Printing')
@section('content')
<section class="page-heading"><div class="container"><div class="breadcrumb-line"><a href="{{ route('home') }}">Beranda</a><span>/</span><span>Pesanan Saya</span></div><div class="d-flex justify-content-between align-items-end flex-wrap gap-2"><div><h1>Pesanan Saya</h1><p class="mb-0">Riwayat dan status pesanan akun {{ auth()->user()->email }}.</p></div><a class="btn-outline-dark btn-sm px-3 py-2" href="{{ route('account.profile') }}">Profil &amp; Alamat</a></div></div></section>
<section class="section-pad"><div class="container">
 @forelse($orders as $order)
  <a class="order-row" href="{{ route('account.orders.show', ['order' => $order->order_number]) }}">
   <div><b>{{ $order->order_number }}</b><small class="d-block muted">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->items_count }} item</small></div>
   <div class="text-end"><span class="status-pill">{{ $order->status }}</span><b class="d-block mt-1">{{ $order->formatted_total }}</b></div>
  </a>
 @empty
  <div class="empty-state"><h2>Belum ada pesanan</h2><p>Pesanan yang Anda buat akan muncul di sini.</p><a class="btn-primary" href="{{ route('products.index') }}">Jelajahi Produk</a></div>
 @endforelse
 <div class="pagination-wrap">{{ $orders->links() }}</div>
</div></section>
@endsection
