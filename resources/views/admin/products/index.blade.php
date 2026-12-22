@extends('admin.layout')
@section('title','Kelola Produk')
@section('content')
<div class="admin-title">
 <div>
  <span class="eyebrow">KATALOG</span>
  <h1>Kelola Produk</h1>
  <p>Tambah, cari, dan perbarui produk beserta varian SKU dan harga grosirnya.</p>
 </div>
 <a class="btn-primary" href="{{ route('admin.produk.create') }}">+ Tambah Produk</a>
</div>

<form class="admin-panel mb-3 row g-2 align-items-center" method="GET" action="{{ route('admin.produk.index') }}">
 <div class="col-md-5"><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Cari nama, slug, atau kategori produk..."></div>
 <div class="col-md-4">
  <select class="form-select form-select-sm" name="kategori">
   <option value="">Semua kategori</option>
   @foreach($categories as $cat)
    <option value="{{ $cat }}" @selected(request('kategori') === $cat)>{{ $cat }}</option>
   @endforeach
  </select>
 </div>
 <div class="col-md-3 d-flex gap-2">
  <button class="btn btn-sm btn-primary" type="submit">Filter</button>
  @if(request()->hasAny(['q','kategori']))<a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.produk.index') }}">Reset</a>@endif
 </div>
</form>

<div class="admin-panel table-responsive">
 <table class="table align-middle">
  <thead><tr><th>Produk</th><th>Kategori</th><th>Harga Mulai</th><th>Varian SKU</th><th>Aktif</th><th>Aksi</th></tr></thead>
  <tbody>
   @forelse($products as $product)
    @php $skuCount = count($product->product_options['skus'] ?? []); @endphp
    <tr>
     <td>
      <div class="d-flex align-items-center gap-2">
       @if($product->image_url)<img src="{{ $product->image_url }}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">@endif
       <div><b>{{ $product->name }}</b><div class="muted small">{{ $product->slug }}</div></div>
      </div>
     </td>
     <td>{{ $product->category }}</td>
     <td>Rp {{ number_format($product->price,0,',','.') }} / {{ $product->unit }}</td>
     <td>{{ $skuCount > 0 ? $skuCount.' SKU' : 'Standar' }}</td>
     <td>{{ $product->is_active ? 'Ya' : 'Tidak' }}</td>
     <td class="d-flex gap-2">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.produk.edit',$product) }}">Edit</a>
      <form method="POST" action="{{ route('admin.produk.destroy',$product) }}" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
     </td>
    </tr>
   @empty
    <tr><td colspan="6">Produk tidak ditemukan.</td></tr>
   @endforelse
  </tbody>
 </table>
 {{ $products->links() }}
</div>
@endsection
