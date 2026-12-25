@extends('layouts.app')
@section('title','Checkout | MDN Printing')
@section('content')
@php
    $initialRegion = old('region_code', $defaultAddress?->region_code ?? 'jatim_dekat');
    $billableKg = $weightGrams <= 0 ? 0 : max(1, (int) ceil($weightGrams / 1000));
@endphp
<section class="page-heading"><div class="container"><h1>Checkout Pesanan</h1><p>Pilih alamat, layanan pengiriman, dan unggah file desain untuk menyelesaikan pesanan.</p></div></section>
<section class="section-pad"><div class="container checkout-grid"><form method="POST" enctype="multipart/form-data" action="{{ route('checkout.store') }}" class="form-panel" id="checkout-form">@csrf
@if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif

@if($addresses->count())
<div class="mb-4">
 <div class="d-flex justify-content-between align-items-center mb-2">
  <h2 class="mb-0">Pilih Alamat Tersimpan</h2>
  <a class="text-link small fw-bold" href="{{ route('account.profile') }}">Kelola Alamat</a>
 </div>
 <div class="d-grid gap-2">
  @foreach($addresses as $addr)
   <label class="bc-sla-card addr-choice">
    <input type="radio" name="address_id" value="{{ $addr->id }}"
     data-name="{{ $addr->recipient_name }}"
     data-phone="{{ $addr->phone }}"
     data-region="{{ $addr->region_code }}"
     data-city="{{ $addr->city_name }}"
     data-address="{{ $addr->full_address }}"
     @checked((string) old('address_id', $defaultAddress?->id) === (string) $addr->id)>
    <span>
     <b>{{ $addr->label }}</b> @if($addr->is_default)<span class="status-pill ms-1">Utama</span>@endif
     <small class="d-block text-muted fw-normal">{{ $addr->recipient_name }} ({{ $addr->phone }}) — {{ $addr->full_address }}, {{ $addr->city_name }}</small>
    </span>
   </label>
  @endforeach
  <label class="bc-sla-card addr-choice">
   <input type="radio" name="address_id" value="" @checked(old('address_id') === '')>
   <span><b>Gunakan Alamat Baru</b><small class="d-block text-muted fw-normal">Isi alamat pengiriman baru pada form di bawah.</small></span>
  </label>
 </div>
</div>
@endif

<h2>Data Penerima &amp; Alamat</h2>
<label class="form-label">Nama lengkap *</label>
<input class="form-control" id="chk-name" name="customer_name" value="{{ old('customer_name', $defaultAddress?->recipient_name ?? auth()->user()->name) }}" required>
<label class="form-label mt-3" for="checkout-email">Email terverifikasi</label>
<input class="form-control" type="email" id="checkout-email" value="{{ auth()->user()->email }}" readonly>
<input type="hidden" name="customer_email" value="{{ auth()->user()->email }}">
<label class="form-label mt-3">Nomor WhatsApp *</label>
<input class="form-control" id="chk-phone" name="customer_phone" value="{{ old('customer_phone', $defaultAddress?->phone ?? auth()->user()->phone) }}" required>

<div class="row g-2 mt-2">
 <div class="col-md-7">
  <label class="form-label">Wilayah Tujuan Ongkir *</label>
  <select class="form-select" id="chk-region" name="region_code" required>
   @foreach($regions as $code => $info)
    <option value="{{ $code }}" @selected($initialRegion === $code)>{{ $info['label'] }}</option>
   @endforeach
  </select>
 </div>
 <div class="col-md-5">
  <label class="form-label">Kota / Kecamatan</label>
  <input class="form-control" id="chk-city" name="city_name" placeholder="Contoh: Gubeng, Surabaya" value="{{ old('city_name', $defaultAddress?->city_name) }}">
 </div>
</div>

<label class="form-label mt-3">Alamat lengkap (Jalan, RT/RW, Patokan) *</label>
<textarea class="form-control" id="chk-address" name="shipping_address" rows="3" required>{{ old('shipping_address', $defaultAddress?->full_address) }}</textarea>

<label class="d-flex align-items-center gap-2 mt-2 small" id="save-addr-wrap" style="{{ $addresses->count() ? 'display:none !important' : '' }}">
 <input type="checkbox" name="save_address" value="1" @checked(old('save_address', !$addresses->count()))> Simpan alamat ini ke buku alamat saya
</label>

<label class="d-flex align-items-start gap-2 mt-3 small">
 <input type="checkbox" name="whatsapp_notifications_opt_in" value="1" @checked(old('whatsapp_notifications_opt_in'))>
 <span>Saya setuju menerima pembaruan pesanan ini melalui WhatsApp (opsional). Email tetap digunakan untuk detail pesanan.</span>
</label>

<label class="form-label mt-3">Pilih Kurir / Layanan Pengiriman * <small class="text-muted">(Estimasi berat: {{ $billableKg }} kg)</small></label>
<div class="d-grid gap-2" id="shipping-options-list"></div>

<label class="form-label mt-3">Upload file desain tambahan (jika belum diunggah di halaman produk)</label>
<input class="form-control" type="file" name="design_files[]" multiple accept=".pdf,.cdr,.ai,.zip,.jpg,.jpeg,.png,.psd,.eps,.tif,.tiff">
<small class="text-muted">Maksimal 10 file, masing-masing {{ config('mdn.max_upload_mb',50) }} MB.</small>

<label class="form-label mt-3">Metode Pembayaran *</label>
<div class="d-grid gap-2">
 <label class="bc-sla-card">
  <input type="radio" name="payment_method" value="transfer_bca" {{ old('payment_method', 'transfer_bca') === 'transfer_bca' ? 'checked' : '' }}>
  <span><b>Transfer Bank BCA</b><small class="d-block text-muted fw-normal">Nomor rekening dan total tagihan tampil setelah checkout, lalu unggah bukti transfer.</small></span>
 </label>
 @if(config('midtrans.server_key'))
 <label class="bc-sla-card">
  <input type="radio" name="payment_method" value="midtrans" {{ old('payment_method') === 'midtrans' ? 'checked' : '' }}>
  <span><b>Pembayaran Online (QRIS / VA / E-Wallet — Midtrans)</b><small class="d-block text-muted fw-normal">Verifikasi otomatis tanpa perlu unggah bukti transfer.</small></span>
 </label>
 @endif
</div>

<label class="form-label mt-3">Catatan pesanan</label>
<textarea class="form-control" name="notes" rows="2">{{ old('notes') }}</textarea>
<button class="btn-primary mt-4" type="submit">Buat Pesanan</button>
</form>

<aside class="form-panel">
<h2>Ringkasan Pesanan</h2>
@foreach($cart as $item)
@php
    $spec = $item['specifications'] ?? [];
    $itemSubtotal = $item['subtotal'] ?? ($item['price'] * $item['quantity']);
@endphp
<div class="summary-row">
 <span>
  {{ $item['name'] }} × {{ $item['quantity'] }} {{ $item['unit'] }}
  <small class="d-block text-muted">{{ $spec['material'] ?? '' }}@if(!empty($spec['finishing']) && $spec['finishing'] !== 'Tanpa finishing') · {{ $spec['finishing'] }}@endif @if(!empty($spec['sla'])) · {{ $spec['sla'] }}@endif</small>
  @if(!empty($item['design']['original_name']))<small class="d-block text-success">Desain: {{ $item['design']['original_name'] }}</small>@elseif(!empty($item['design']['link']))<small class="d-block text-primary">Link desain terlampir</small>@endif
 </span>
 <b>{{ $itemSubtotal > 0 ? 'Rp '.number_format($itemSubtotal,0,',','.') : 'Konfirmasi admin' }}</b>
</div>
@endforeach
<hr>
<div class="summary-row"><span>Subtotal produk</span><b>Rp {{ number_format($subtotal,0,',','.') }}</b></div>
<div class="summary-row"><span>Ongkos kirim (<span id="sum-courier-name">Ambil di Toko</span>)</span><b id="sum-shipping">Rp 0</b></div>
<div class="summary-row total"><span>Total tagihan</span><b id="sum-grand">Rp {{ number_format($subtotal,0,',','.') }}</b></div>
<div class="alert alert-info small mt-3 mb-0" id="shipping-total-note" role="status">Pilih layanan pengiriman untuk melihat apakah ongkir langsung terhitung atau perlu konfirmasi admin.</div>
<p class="muted small mt-3">Batas waktu pembayaran adalah 1×24 jam setelah total tagihan tampil agar pesanan segera masuk antrean produksi.</p>
</aside></div></section>

@push('scripts')
<script type="application/json" id="shipping-matrix">@json($shippingMatrix)</script>
<script>
(() => {
 const matrix = JSON.parse(document.getElementById('shipping-matrix').textContent || '{}');
 const subtotal = {{ (int) $subtotal }};
 const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
 const regionSel = document.getElementById('chk-region');
 const listEl = document.getElementById('shipping-options-list');
 const sumShipping = document.getElementById('sum-shipping');
 const sumGrand = document.getElementById('sum-grand');
 const sumCourier = document.getElementById('sum-courier-name');
 const shippingNote = document.getElementById('shipping-total-note');
 let pickedCode = @json(old('shipping_option', 'pickup'));

 function renderShipping() {
  const opts = matrix[regionSel.value] || {};
  const entries = Object.values(opts);
  if (!entries.some(o => o.code === pickedCode)) pickedCode = entries[0]?.code || 'pickup';
  listEl.innerHTML = '';
  entries.forEach(opt => {
   const lbl = document.createElement('label');
   lbl.className = 'bc-sla-card justify-content-between';
   const priceTxt = opt.auto_pay ? (opt.cost === 0 ? 'Gratis' : fmt(opt.cost)) : 'Konfirmasi Admin';
   lbl.innerHTML = `
    <span class="d-flex align-items-center gap-2">
     <input type="radio" name="shipping_option" value="${opt.code}" ${opt.code === pickedCode ? 'checked' : ''}>
     <span><b>${opt.courier} — ${opt.service}</b><small class="d-block text-muted fw-normal">${opt.eta}</small></span>
    </span>
    <b class="text-primary">${priceTxt}</b>
   `;
   lbl.querySelector('input').addEventListener('change', () => {
    pickedCode = opt.code;
    updateSummary(opt);
   });
   listEl.appendChild(lbl);
   if (opt.code === pickedCode) updateSummary(opt);
  });
 }

 function updateSummary(opt) {
  sumCourier.textContent = `${opt.courier} (${opt.service})`;
  sumShipping.textContent = opt.auto_pay ? fmt(opt.cost) : 'Konfirmasi Admin';
  sumGrand.textContent = opt.auto_pay ? fmt(subtotal + opt.cost) : fmt(subtotal) + ' + Ongkir';
  shippingNote.className = `alert small mt-3 mb-0 ${opt.auto_pay ? 'alert-success' : 'alert-warning'}`;
  shippingNote.textContent = opt.auto_pay
   ? 'Ongkir sudah dihitung berdasarkan wilayah dan estimasi berat. Total di atas adalah total tagihan pesanan.'
   : 'Ongkir belum final. Admin akan mengonfirmasi ongkir dan total melalui email; jangan melakukan pembayaran sebelum total akhir diinformasikan.';
 }

 document.querySelectorAll('.addr-choice input[type="radio"]').forEach(r => {
  r.addEventListener('change', () => {
   const saveWrap = document.getElementById('save-addr-wrap');
   if (r.value) {
    document.getElementById('chk-name').value = r.dataset.name || '';
    document.getElementById('chk-phone').value = r.dataset.phone || '';
    document.getElementById('chk-region').value = r.dataset.region || 'jatim_dekat';
    document.getElementById('chk-city').value = r.dataset.city || '';
    document.getElementById('chk-address').value = r.dataset.address || '';
    if (saveWrap) saveWrap.style.setProperty('display', 'none', 'important');
    renderShipping();
   } else {
    if (saveWrap) saveWrap.style.setProperty('display', 'flex', 'important');
   }
  });
 });

 regionSel.addEventListener('change', renderShipping);
 renderShipping();
})();
</script>
@endpush
@endsection
