@extends('layouts.app')
@section('title','Pesanan '.$order->order_number.' | MDN Printing')
@section('content')
<section class="page-heading"><div class="container"><div class="breadcrumb-line"><a href="{{ route('home') }}">Beranda</a><span>/</span><a href="{{ route('account.orders') }}">Pesanan Saya</a><span>/</span><span>{{ $order->order_number }}</span></div><h1>Detail Pesanan</h1></div></section>
<section class="section-pad"><div class="container narrow">
 <div class="form-panel">
  <div class="d-flex justify-content-between flex-wrap gap-2"><div><span class="eyebrow">KODE TRANSAKSI</span><h2>{{ $order->order_number }}</h2></div><div class="d-flex align-items-start gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('account.orders.invoice', ['order' => $order->order_number]) }}" target="_blank">Cetak Invoice</a><span class="status-pill">{{ $order->status }}</span></div></div>
  <p class="mb-1">Tanggal: {{ $order->created_at->format('d/m/Y H:i') }}</p>
  <p class="mb-1">Penerima: <b>{{ $order->customer_name }}</b> · {{ $order->customer_phone }}</p>
  <p class="mb-1">Alamat: {{ $order->shipping_address }}</p>
  @if($order->shipping_courier || $order->tracking_number)
   <p class="mb-1">Pengiriman: <b>{{ $order->shipping_courier ?: 'Ekspedisi' }}</b>@if($order->shipping_service) ({{ $order->shipping_service }})@endif @if($order->tracking_number)· Resi: <b class="text-primary">{{ $order->tracking_number }}</b>@endif</p>
  @endif
  @if($order->notes)<p class="muted">Catatan: {{ $order->notes }}</p>@endif
  @if($order->statusHistories->isNotEmpty())
   <h2 class="h5 fw-bold mt-4">Perkembangan Pesanan</h2>
   <ol class="order-timeline">
    @foreach($order->statusHistories as $history)
     <li class="{{ $loop->last ? 'is-current' : '' }}"><strong>{{ $history->status }}</strong><time>{{ $history->created_at->format('d/m/Y H:i') }}</time></li>
    @endforeach
   </ol>
  @else
   <p class="muted small mt-3">Riwayat perubahan status akan tercatat mulai pembaruan berikutnya.</p>
  @endif
  <hr>
  @foreach($order->items as $item)
   @php $spec = $item->specifications ?? []; @endphp
   <div class="summary-row">
    <span>
     {{ $item->product_name }} × {{ $item->quantity }} {{ $spec['unit'] ?? '' }}
     @if(!empty($spec['material']) || !empty($spec['finishing']) || !empty($spec['sla']))
      <small class="d-block text-muted">{{ $spec['material'] ?? '' }}@if(!empty($spec['finishing']) && $spec['finishing'] !== 'Tanpa finishing') · {{ $spec['finishing'] }}@endif @if(!empty($spec['sla'])) · {{ $spec['sla'] }}@endif</small>
     @endif
     @if(!empty($spec['design_link']))<small class="d-block text-primary">Link desain: {{ $spec['design_link'] }}</small>@endif
    </span>
    <b>{{ $item->subtotal > 0 ? 'Rp '.number_format($item->subtotal,0,',','.') : 'Harga menunggu konfirmasi' }}</b>
   </div>
  @endforeach
  @if($order->shipping_cost > 0)<div class="summary-row"><span>Ongkos kirim</span><b>Rp {{ number_format($order->shipping_cost,0,',','.') }}</b></div>@endif
  <div class="summary-row total mt-3"><span>Total</span><b>{{ $order->formatted_total }}</b></div>
  <div class="mt-3"><b>Status pembayaran:</b> {{ strtoupper($order->payment_status ?? 'unpaid') }}
  @if($order->status === 'Menunggu pembayaran' && !in_array($order->payment_status, ['paid', 'settlement', 'capture'], true) && $order->grand_total > 0)
    <div class="border rounded-3 p-3 mt-3 bg-light">
      <b>Opsi 1: Pembayaran Otomatis Online (Midtrans — QRIS / Virtual Account / E-Wallet)</b>
      @if(config('midtrans.server_key'))
        <p class="small text-muted mb-2 mt-1">Pembayaran terverifikasi otomatis tanpa perlu unggah bukti transfer.</p>
        <form method="POST" action="{{ route('midtrans.pay', $order->order_number) }}">@csrf
          <button class="btn-primary" type="submit">Bayar Online via Midtrans</button>
        </form>
      @else
        <p class="small text-muted mb-0 mt-1">Pembayaran online Midtrans belum diaktifkan admin (`MIDTRANS_SERVER_KEY` belum diisi). Silakan gunakan Transfer Bank BCA di bawah.</p>
      @endif
    </div>

    <div class="alert alert-info mt-3"><b>Opsi 2: Transfer Bank BCA</b><br>
      Bank: {{ config('bank_transfer.bank_name', 'BCA') }}<br>
      Nomor rekening: <b>{{ config('bank_transfer.account_number') ?: 'Menunggu pengaturan admin' }}</b><br>
      Atas nama: <b>{{ config('bank_transfer.account_holder') ?: 'Menunggu pengaturan admin' }}</b><br>
      Jumlah transfer: <b>{{ $order->formatted_total }}</b><br>
      Gunakan nomor pesanan <b>{{ $order->order_number }}</b> sebagai berita transfer.
    </div>
    @if($order->payment_status === 'pending_review')
      <p class="text-warning">Bukti transfer sudah dikirim dan sedang diperiksa Finance.</p>
    @else
      <form method="POST" enctype="multipart/form-data" action="{{ route('bank-transfer.proof', $order->order_number) }}" class="mt-3">@csrf
        <label class="form-label">Upload bukti transfer (JPG, PNG, PDF maks. 5 MB)</label>
        <input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
        <label class="form-label mt-2">Nomor referensi transfer (opsional)</label>
        <input class="form-control" name="payment_reference" maxlength="100" value="{{ old('payment_reference') }}">
        <button class="btn-primary mt-3" type="submit">Kirim Bukti Transfer</button>
      </form>
    @endif
  @elseif(in_array($order->payment_status, ['paid', 'settlement', 'capture'], true))
    <p class="text-success mt-2">Pembayaran diterima pada {{ optional($order->paid_at)->format('d/m/Y H:i') }}.</p>
  @elseif($order->status === 'Menunggu konfirmasi' || $order->grand_total <= 0)
    <p class="muted small mt-2">Pesanan menunggu konfirmasi spesifikasi dan total akhir dari admin. Silakan tunggu sebelum transfer.</p>
  @elseif($order->payment_status === 'rejected')
    <p class="text-danger mt-2">Bukti transfer ditolak. Silakan hubungi admin untuk pemeriksaan.</p>
  @else
    <p class="muted small mt-2">Menunggu konfirmasi pembayaran.</p>
  @endif
  </div>
 </div>
</div></section>
@endsection
