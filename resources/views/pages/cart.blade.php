@extends('layouts.app')
@section('title','Keranjang | MDN Printing')
@section('content')
<section class="page-heading"><div class="container"><h1>Keranjang Belanja</h1><p>Periksa kembali spesifikasi, ubah jumlah pesanan, dan lanjutkan ke checkout.</p></div></section>
<section class="section-pad"><div class="container narrow">
@if(empty($cart))<div class="empty-state"><h2>Keranjang masih kosong</h2><p>Silakan pilih produk terlebih dahulu.</p><a class="btn-primary" href="{{ route('products.index') }}">Lihat Produk</a></div>
@else
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Produk &amp; spesifikasi</th><th>Harga/unit</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody>
@foreach($cart as $key=>$item)
@php
    $spec = $item['specifications'] ?? [];
    $itemSubtotal = $item['subtotal'] ?? ($item['price'] * $item['quantity']);
    $design = $item['design'] ?? [];
    $minQty = max(1, (int) ($spec['min_qty'] ?? 1));
    $stepQty = max(1, (int) ($spec['step_qty'] ?? 1));
@endphp
<tr>
    <td>
        <b><a href="{{ route('products.show', $item['slug']) }}">{{ $item['name'] }}</a></b>
        @if(!empty($spec))
            <div class="muted small">
                @if(!empty($spec['calc_mode']) && $spec['calc_mode'] === 'cetak_meteran')
                    {{ $spec['length_m'] ?? 1 }} × {{ $spec['width_m'] ?? 1 }} m (Bahan {{ $spec['roll_width_m'] ?? 1.2 }} m · Dihargai {{ $spec['area_m2'] ?? 1 }} m²) ·
                @elseif(!empty($spec['calc_mode']) && $spec['calc_mode'] === 'cetak_buku')
                    {{ $spec['page_count'] ?? 1 }} halaman ·
                @elseif(!empty($spec['width_cm']))
                    {{ $spec['width_cm'] }} × {{ $spec['height_cm'] }} cm ·
                @endif
                {{ $spec['material'] ?? '' }}
                @if(!empty($spec['finishing']) && $spec['finishing'] !== 'Tanpa finishing') · {{ $spec['finishing'] }}@endif
                @if(!empty($spec['sla'])) · <span class="text-primary fw-semibold">{{ $spec['sla'] }}</span>@endif
            </div>
        @endif
        @if(!empty($spec['role_discount_label']))
            <div class="small text-success fw-semibold">{{ $spec['role_discount_label'] }}</div>
        @endif
        @if(!empty($design['original_name']))
            <div class="small text-success mt-1">File desain: {{ $design['original_name'] }}</div>
        @elseif(!empty($design['link']))
            <div class="small text-primary mt-1">Link desain terlampir</div>
        @else
            <div class="small muted mt-1">Desain: {{ ($design['type'] ?? '') === 'email' ? 'Kirim via email / saat checkout' : 'Unggah saat checkout' }}</div>
        @endif
        @if(!empty($spec['note']))
            <div class="small muted">Catatan: {{ $spec['note'] }}</div>
        @endif
    </td>
    <td>Rp {{ number_format($item['price'],0,',','.') }}</td>
    <td>
        <div class="d-flex align-items-center gap-1 flex-nowrap">
            <form method="POST" action="{{ route('cart.update', $key) }}">@csrf @method('PATCH')
                <input type="hidden" name="delta" value="-1">
                <button class="btn btn-sm btn-outline-secondary" type="submit" @disabled($item['quantity'] <= $minQty)>-</button>
            </form>
            <form method="POST" action="{{ route('cart.update', $key) }}" class="d-flex align-items-center gap-1">@csrf @method('PATCH')
                <input class="form-control form-control-sm text-center" style="width:72px" type="number" name="quantity" min="{{ $minQty }}" step="{{ $stepQty }}" value="{{ $item['quantity'] }}" onchange="this.form.submit()">
            </form>
            <form method="POST" action="{{ route('cart.update', $key) }}">@csrf @method('PATCH')
                <input type="hidden" name="delta" value="1">
                <button class="btn btn-sm btn-outline-secondary" type="submit">+</button>
            </form>
        </div>
        <small class="d-block muted mt-1">{{ $item['unit'] }}@if($minQty > 1) · min {{ $minQty }}@endif @if($stepQty > 1) · kelipatan {{ $stepQty }}@endif</small>
    </td>
    <td><b>Rp {{ number_format($itemSubtotal,0,',','.') }}</b></td>
    <td><form method="POST" action="{{ route('cart.destroy',$key) }}">@csrf<button class="btn-remove">Hapus</button></form></td>
</tr>
@endforeach
</tbody></table></div>
<div class="cart-total"><span>Subtotal ({{ number_format(max(0.1, ($totalWeightGrams ?? 0) / 1000), 1, ',', '.') }} kg estimasi berat)</span><strong>Rp {{ number_format($subtotal,0,',','.') }}</strong></div>
<p class="muted small">Pilih wilayah dan kurir di Checkout untuk melihat ongkir. Untuk ekspedisi khusus, admin akan mengonfirmasi ongkir dan total akhir sebelum pembayaran.</p>
<div class="d-flex justify-content-between flex-wrap gap-2"><a class="btn-outline-dark" href="{{ route('products.index') }}">Tambah Produk</a><a class="btn-primary" href="{{ route('checkout.index') }}">Lanjut Checkout</a></div>
@endif
</div></section>
@endsection
