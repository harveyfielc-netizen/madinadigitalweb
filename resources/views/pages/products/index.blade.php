@extends('layouts.app')
@section('title', (request('kategori') ?: 'Produk Percetakan').' | MDN Printing')
@section('content')
<section class="bc-section">
    <h1 class="bc-title">{{ request('kategori') ?: 'Semua Produk' }}</h1>
    <form class="bc-filter" method="GET" action="{{ route('products.index') }}">
        <input class="bc-input" name="q" value="{{ request('q') }}" placeholder="Cari nama produk..." aria-label="Cari produk">
        <select class="bc-select" name="kategori" aria-label="Kategori">
            <option value="">Semua kategori</option>
            @foreach($categories as $category)<option value="{{ $category }}" @selected(request('kategori') === $category)>{{ $category }}</option>@endforeach
        </select>
        <button class="bc-btn bc-btn-inline" type="submit">Cari Produk</button>
    </form>
    <div class="bc-grid">
        @forelse($products as $product)@include('partials.product-card', ['product' => $product])
        @empty<div class="empty-state" style="grid-column:1/-1">Produk tidak ditemukan. Coba kata kunci lain.</div>@endforelse
    </div>
    <div class="pagination-wrap">{{ $products->links() }}</div>
</section>
@endsection
