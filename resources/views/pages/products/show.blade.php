@extends('layouts.app')
@section('title', $product->name.' | MDN Printing')
@section('meta_description', $product->short_description ?: ('Cetak '.$product->name.' custom dengan harga grosir bertingkat di MDN Printing.'))
@section('og_type', 'product')
@if($product->image_url)@section('og_image', url($product->image_url))@endif
@section('content')
@php
    $opts = $product->product_options ?? [];
    $isSkuV2 = ($opts['version'] ?? 0) === 2 && !empty($opts['skus']);
    $maxMb = config('mdn.max_upload_mb', 50);
    $customerTier = auth()->check() ? auth()->user()->effectiveCustomerTier() : 'reguler';

    // Legacy fallback variables
    $mode = $opts['dimension_mode'] ?? (in_array(strtolower(trim($product->unit)), ['m²','m2','meter persegi','meter²'], true) ? 'area' : 'piece');
    $materials = $opts['materials'] ?? array_keys(config('mdn.materials', []));
    $finishings = $opts['finishings'] ?? array_keys(config('mdn.finishings', []));
    $tiers = $product->tiers();
    $lead = $product->leadTimeForQuantity(1);
    $needsQuote = $product->price_on_request || ($opts['manual_quote'] ?? false) || $product->price <= 0;
@endphp

@if($isSkuV2)
@php
    $skus = $opts['skus'];
    $secondaryNames = $opts['secondary_variants'] ?? [];
    $firstSku = collect($skus)->firstWhere('id', $startingQuote['sku_id'] ?? null) ?? $skus[0];
    $uniqueSpecs = collect($skus)->pluck('spec')->unique()->values()->all();
@endphp
<form method="POST" action="{{ route('cart.store', $product) }}" enctype="multipart/form-data" id="price-form">
@csrf
<input type="hidden" name="sku_id" id="sku_id" value="{{ $firstSku['id'] }}">
<input type="hidden" name="sla" id="sla_input" value="">
<input type="hidden" name="design_type" id="design_type" value="upload">

<div class="bc-detail">
 <div class="bc-panel"><div class="bc-detail-main">
  <div class="bc-detail-img">@if($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}">@else<div class="bc-ph bc-ph-lg"><b>{{ strtoupper(mb_substr($product->name,0,2)) }}</b><small>MDN PRINTING</small></div>@endif</div>
  <div>
   <h1 class="bc-pname">{{ $product->name }}</h1>
   <div class="bc-label">Info &amp; Deskripsi Produk</div>
   <div class="bc-box">
    <p class="mb-1">Kategori: <b>{{ $product->category }}</b></p>
    <hr>
    <div class="bc-minilabel">Deskripsi Cetak</div>
    <div class="bc-desc" id="sku-desc">{{ $firstSku['description'] ?? ($product->description ?: $product->short_description) }}</div>
   </div>

   <div id="tiers-wrap" class="mt-4">
    <div class="bc-label">Daftar Harga Grosir</div>
    <div class="bc-tiers" id="tiers"></div>
   </div>

   <div class="bc-label mt-4">Konfigurasi Pesanan</div>
   <div class="bc-box bc-config">
    @if($errors->any())<div class="alert alert-danger py-2 mt-2 mb-0 small">{{ $errors->first() }}</div>@endif

    <div class="bc-field">
     <label for="spec-select">Pilihan Spesifikasi Dasar</label>
     <select class="bc-select" id="spec-select">
      @foreach($uniqueSpecs as $spec)
       <option value="{{ $spec }}" @selected($spec === ($firstSku['spec'] ?? null))>{{ $spec }}</option>
      @endforeach
     </select>
    </div>

    <div id="secondary-variants-wrap"></div>

    <div id="meteran-wrap" style="display:none">
     <div class="bc-two">
      <div class="bc-field"><label for="length_m">Panjang (Meter)</label><input class="bc-input" type="number" step="0.1" min="0.1" name="length_m" id="length_m" value="1"></div>
      <div class="bc-field"><label for="width_m">Lebar (Meter)</label><input class="bc-input" type="number" step="0.1" min="0.1" name="width_m" id="width_m" value="1"></div>
     </div>
     <div class="bc-field">
      <label>Lebar Bahan Terpilih</label>
      <div class="bc-meter-pills" id="meter-pills"></div>
     </div>
     <div class="bc-calc-box" id="meter-calc-box"></div>
    </div>

    <div id="buku-wrap" style="display:none">
     <div class="bc-field">
      <label for="page_count">Jumlah Halaman</label>
      <input class="bc-input" type="number" min="1" step="1" name="page_count" id="page_count" value="1">
      <p class="bc-hint bc-hint-info" id="buku-calc-hint" style="display:none"></p>
     </div>
    </div>

    <div id="finishings-wrap"></div>

    <div class="bc-field">
     <label for="quantity">Jumlah Pesanan (<span id="qty-unit-label">{{ $firstSku['unit'] }}</span>)</label>
     <input class="bc-input" type="number" name="quantity" id="quantity" min="{{ $firstSku['min_qty'] }}" step="{{ $firstSku['step_qty'] }}" value="{{ $firstSku['min_qty'] }}" required>
     <p class="bc-hint" id="qty-hint" style="display:none"></p>
    </div>

    <div class="bc-field">
     <label for="note">Catatan Cetak</label>
     <textarea class="bc-input" name="note" id="note" rows="3" maxlength="500" placeholder="Contoh: Potong pola, laminasi doff, catatan warna...">{{ old('note') }}</textarea>
    </div>

    <div id="sla-wrap" class="mt-4" style="display:none">
     <div class="bc-label">Estimasi / SLA Pengerjaan</div>
     <div class="bc-sla-list" id="sla-list"></div>
    </div>

    <div class="mt-3" id="quote-warning" style="display:none">
     <div class="alert alert-warning small mb-2">Harga spesifikasi ini memerlukan konfirmasi admin sesuai detail pesanan Anda.</div>
     <a class="bc-btn" href="https://wa.me/6285196178275?text={{ rawurlencode('Halo MDN Printing, saya ingin menanyakan harga untuk produk '.$product->name) }}" target="_blank" rel="noopener">Tanya Harga via WhatsApp</a>
    </div>
    <button class="bc-btn mt-3" type="submit" id="btn-add-cart">Tambah Keranjang</button>
   </div>
  </div>
 </div></div>

 <aside class="bc-side">
  <div class="bc-panel">
   <div class="bc-label">Ringkasan</div>
   <div class="bc-sum-row">
    <span>
     <span id="sum-qty-label">Harga (1 {{ $firstSku['unit'] }})</span>
     <button type="button" class="bc-breakdown-btn" id="toggle-breakdown" title="Rincian harga satuan">?</button>
    </span>
    <span>
     <span class="bc-strike" id="sum-strike" style="display:none"></span>
     <b id="sum-unit">—</b>
    </span>
   </div>
   <div class="bc-breakdown" id="unit-breakdown" style="display:none"></div>
   <div id="sum-tier-badge" class="text-end mb-1" style="display:none"><span class="badge bg-success-subtle text-success fw-bold" id="sum-tier-text"></span></div>
   <div class="bc-sum-row" id="sum-fin-row" style="display:none">
    <span>Jasa Tambahan</span>
    <b id="sum-fin">+ Rp 0</b>
   </div>
   <div class="bc-sum-row">
    <span>Estimasi Waktu</span>
    <b class="bc-warn-text" id="sum-lead">—</b>
   </div>
   <div class="bc-total">
    <small>Total Estimasi</small>
    <strong id="estimate">—</strong>
   </div>
   <p class="muted small mb-0">Harga otomatis menyesuaikan spesifikasi, tier grosir, dan finishing pilihan Anda.</p>
  </div>

  <div class="bc-panel">
   <div class="bc-label">File Desain</div>
   <div class="bc-tabs">
    <button type="button" class="bc-tab is-active" data-tab="upload">Upload</button>
    <button type="button" class="bc-tab" data-tab="link">Link</button>
    <button type="button" class="bc-tab" data-tab="email">Email / Nanti</button>
   </div>
   <div id="tab-upload">
    <input type="file" name="design_file" id="design-file-input" class="d-none" accept=".jpg,.jpeg,.png,.tif,.tiff,.pdf,.cdr,.ai,.psd,.eps,.zip">
    <div class="bc-drop" id="design-drop">
     <span>Klik untuk pilih file desain</span>
    </div>
    <div class="bc-file-chip mt-2" id="design-file-chip" style="display:none">
     <span id="design-file-name"></span>
     <button type="button" class="bc-file-clear" id="design-file-clear">×</button>
    </div>
    <p class="bc-fmt">JPG, PNG, TIF, PDF, CDR, AI, PSD, EPS, ZIP (maks {{ $maxMb }} MB). Opsional di sini, bisa juga unggah saat Checkout.</p>
   </div>
   <div id="tab-link" style="display:none">
    <input type="url" class="bc-input" name="design_link" id="design-link-input" placeholder="Paste link Google Drive / Cloud..." value="{{ old('design_link') }}">
    <p class="bc-fmt">Pastikan link dapat diakses publik oleh tim produksi.</p>
   </div>
   <div id="tab-email" style="display:none">
    <div class="bc-calc-box text-center mt-0">
     <div class="small text-muted">Kirim file desain ke email:</div>
     <div class="fw-bold text-primary">mdnprinting51@gmail.com</div>
     <div class="small text-muted mt-1">Atau unggah file langsung di halaman Checkout nanti.</div>
    </div>
   </div>
  </div>

  <div class="bc-best">
   <h3>Layanan Terbaik</h3>
   <div><p><b>Cetak Online</b><span>Mudah &amp; praktis dari rumah.</span></p></div>
   <div><p><b>Harga Transparan</b><span>Grosir bertingkat otomatis.</span></p></div>
   <div><p><b>Jaminan Kualitas</b><span>QC ketat sebelum dikirim.</span></p></div>
  </div>
 </aside>
</div>

<div class="bc-mobile-bar">
 <div class="bc-qty-step">
  <button type="button" id="mob-qty-dec">-</button>
  <input type="number" id="mob-qty-val" value="{{ $firstSku['min_qty'] }}">
  <button type="button" id="mob-qty-inc">+</button>
 </div>
 <div class="text-end flex-fill">
  <div class="small text-muted text-uppercase fw-bold" style="font-size:9px">Total Estimasi</div>
  <div class="fw-black text-primary" style="font-size:15px" id="mob-estimate">—</div>
 </div>
 <button type="submit" class="bc-btn bc-btn-inline py-2 px-3" id="mob-add-cart">Pesan</button>
</div>
</form>

@if($relatedProducts->count())<section class="bc-section"><h2 class="bc-title">Produk Serupa</h2><div class="bc-row">@foreach($relatedProducts as $related)@include('partials.product-card',['product'=>$related])@endforeach</div></section>@endif

@push('scripts')
<script type="application/json" id="sku-data">@json($skus)</script>
<script type="application/json" id="sec-var-data">@json($secondaryNames)</script>
<script>
(() => {
 const skus = JSON.parse(document.getElementById('sku-data').textContent || '[]');
 const secondaryNames = JSON.parse(document.getElementById('sec-var-data').textContent || '[]');
 const customerTier = @json($customerTier);
 if (!skus.length) return;

 const METERAN_WIDTHS = [0.9, 1.2, 1.5, 1.6, 1.8, 2.0, 2.2, 2.5, 2.6, 2.8, 3.2];
 const fmt = n => 'Rp ' + Math.ceil(n).toLocaleString('id-ID');

 const specSelect = document.getElementById('spec-select');
 specSelect.value = @json($firstSku['spec'] ?? '');
 const secWrap = document.getElementById('secondary-variants-wrap');
 const finWrap = document.getElementById('finishings-wrap');
 const meteranWrap = document.getElementById('meteran-wrap');
 const bukuWrap = document.getElementById('buku-wrap');
 const lengthInput = document.getElementById('length_m');
 const widthInput = document.getElementById('width_m');
 const pageInput = document.getElementById('page_count');
 const qtyInput = document.getElementById('quantity');
 const mobQtyInput = document.getElementById('mob-qty-val');
 const skuIdInput = document.getElementById('sku_id');
 const slaInput = document.getElementById('sla_input');
 const slaWrap = document.getElementById('sla-wrap');
 const slaList = document.getElementById('sla-list');

 let selectedSec = @json($firstSku['options'] ?? []);
 let selectedFin = {};
 let selectedSla = @json($startingQuote['sla'] ?? '');

 function currentSku() {
  const spec = specSelect.value;
  let candidates = skus.filter(s => s.spec === spec);
  if (!candidates.length) candidates = skus;
  const exact = candidates.find(s => secondaryNames.every(vn => !selectedSec[vn] || (s.options && s.options[vn] === selectedSec[vn])));
  return exact || candidates[0];
 }

 function renderSecondaryVariants() {
  const spec = specSelect.value;
  const matching = skus.filter(s => s.spec === spec);
  secWrap.innerHTML = '';
  secondaryNames.forEach(vn => {
   const vals = [];
   matching.forEach(s => {
    const v = s.options && s.options[vn];
    if (v && !vals.includes(v)) vals.push(v);
   });
   if (!vals.length) { delete selectedSec[vn]; return; }
   if (!vals.includes(selectedSec[vn])) selectedSec[vn] = vals[0];
   const field = document.createElement('div');
   field.className = 'bc-field';
   field.innerHTML = `<label>${vn}</label>`;
   const sel = document.createElement('select');
   sel.className = 'bc-select';
   vals.forEach(v => {
    const o = document.createElement('option');
    o.value = v; o.textContent = v;
    if (v === selectedSec[vn]) o.selected = true;
    sel.appendChild(o);
   });
   sel.addEventListener('change', () => { selectedSec[vn] = sel.value; onSkuChanged(); });
   field.appendChild(sel);
   secWrap.appendChild(field);
  });
 }

 function effectiveFinishingPrice(fin, effQty) {
  let price = Number(fin.price) || 0;
  let type = fin.type || 'nominal';
  if (fin.tiers && fin.tiers.length) {
   const sorted = [...fin.tiers].sort((a, b) => Number(a.min) - Number(b.min));
   let m = null;
   sorted.forEach(t => { if (effQty >= Number(t.min)) m = t; });
   if (m && Number(m.price) !== 0) {
    price = Number(m.price);
    type = m.type || type;
   }
  }
  return { price, type };
 }

 function renderFinishings(sku) {
  finWrap.innerHTML = '';
  selectedFin = {};
  const groups = sku.finishings || {};
  Object.entries(groups).forEach(([cat, items]) => {
   const hasFree = items.some(i => Number(i.price) === 0);
   const field = document.createElement('div');
   field.className = 'bc-field';
   field.innerHTML = `<label>${cat}</label>`;
   const sel = document.createElement('select');
   sel.className = 'bc-select';
   sel.name = `finishings[${cat}]`;
   if (!hasFree) {
    const opt = document.createElement('option');
    opt.value = ''; opt.textContent = `Tanpa ${cat}`;
    sel.appendChild(opt);
   }
   items.forEach(i => {
    const opt = document.createElement('option');
    opt.value = i.id; opt.textContent = i.name;
    sel.appendChild(opt);
   });
   const defaultItem = hasFree ? items.find(i => Number(i.price) === 0) : null;
   if (defaultItem) { sel.value = defaultItem.id; selectedFin[cat] = defaultItem; }
   const hint = document.createElement('p');
   hint.className = 'bc-hint';
   hint.style.display = 'none';
   sel.addEventListener('change', () => {
    selectedFin[cat] = items.find(i => String(i.id) === String(sel.value)) || null;
    if (selectedFin[cat] && selectedFin[cat].min_qty > 1) {
     hint.textContent = `* Minimum pesan ${selectedFin[cat].min_qty} pcs untuk finishing ini`;
     hint.style.display = 'block';
    } else {
     hint.style.display = 'none';
    }
    enforceQtyAndCalc();
   });
   field.appendChild(sel);
   field.appendChild(hint);
   finWrap.appendChild(field);
  });
 }

 function minQtyFor(sku) {
  let min = Number(sku.min_qty) || 1;
  Object.values(selectedFin).forEach(f => { if (f && Number(f.min_qty) > min) min = Number(f.min_qty); });
  return min;
 }

 function snapQty(sku, val) {
  const min = minQtyFor(sku);
  const step = Number(sku.step_qty) || 1;
  let q = parseInt(val, 10);
  if (isNaN(q) || q < min) q = min;
  if (step > 1 && q % step !== 0) q = Math.ceil(q / step) * step;
  return q;
 }

 function onSkuChanged() {
  const sku = currentSku();
  skuIdInput.value = sku.id;
  document.getElementById('sku-desc').textContent = sku.description || @json($product->description ?: $product->short_description);
  document.getElementById('qty-unit-label').textContent = sku.unit || 'pcs';

  meteranWrap.style.display = sku.calc_mode === 'cetak_meteran' ? 'block' : 'none';
  bukuWrap.style.display = sku.calc_mode === 'cetak_buku' ? 'block' : 'none';

  renderFinishings(sku);
  const q = snapQty(sku, qtyInput.value);
  qtyInput.value = q;
  mobQtyInput.value = q;
  calc();
 }

 function enforceQtyAndCalc() {
  const sku = currentSku();
  const q = snapQty(sku, qtyInput.value);
  qtyInput.value = q;
  mobQtyInput.value = q;
  calc();
 }

 function calc() {
  const sku = currentSku();
  const min = minQtyFor(sku);
  const step = Number(sku.step_qty) || 1;
  qtyInput.min = min;
  qtyInput.step = step;

  const qtyHint = document.getElementById('qty-hint');
  if (step > 1) {
   qtyHint.textContent = `* Minimum order ${min} ${sku.unit} dan harus kelipatan ${step} ${sku.unit}`;
   qtyHint.style.display = 'block';
  } else if (min > 1) {
   qtyHint.textContent = `* Konfigurasi pesanan ini mewajibkan minimum ${min} ${sku.unit}`;
   qtyHint.style.display = 'block';
  } else {
   qtyHint.style.display = 'none';
  }

  let q = parseInt(qtyInput.value, 10);
  if (isNaN(q) || q < 1) q = min;

  let billedArea = 1;
  let pageCount = 1;
  let effQty = q;

  if (sku.calc_mode === 'cetak_meteran') {
   const p = Math.max(0.1, parseFloat(lengthInput.value) || 1);
   const l = Math.max(0.1, parseFloat(widthInput.value) || 1);
   const s = Math.min(p, l);
   const t = Math.max(p, l);
   let rollW = METERAN_WIDTHS.find(w => w >= s) || Math.ceil(s);
   billedArea = Math.max(rollW * t, 1);
   effQty = q * billedArea;

   const pillsEl = document.getElementById('meter-pills');
   const displayWidths = [0.9, 1.2, 1.6, 1.8, 2];
   pillsEl.innerHTML = displayWidths.map(w => `<span class="bc-meter-pill ${rollW===w?'is-active':''}">${w}</span>`).join('')
    + (!displayWidths.includes(rollW) ? `<span class="bc-meter-pill is-active">${rollW}</span>` : '');
   const totalArea = q * rollW * t;
   document.getElementById('meter-calc-box').innerHTML =
    `Perhitungan: ${q} × ${rollW} × ${t} = <b>${totalArea.toFixed(1).replace(/\.0$/,'')} m²</b>` +
    (totalArea < 1 ? `<span class="bc-calc-err">*Minimal order dihitung 1 m²</span>` : '');
  } else if (sku.calc_mode === 'cetak_buku') {
   pageCount = Math.max(1, parseInt(pageInput.value, 10) || 1);
  }

  const rawTiers = sku.tiers || [];
  const allSlas = [...new Set(rawTiers.map(t => t.sla).filter(Boolean))];
  const distinctMins = [...new Set(rawTiers.map(t => Number(t.min)))].sort((a, b) => a - b);
  let matchedMin = distinctMins[0] || 1;
  distinctMins.forEach(m => { if (effQty >= m) matchedMin = m; });
  const slasAtQty = rawTiers.filter(t => Number(t.min) === matchedMin && Number(t.price) > 0).map(t => t.sla);
  const availSlas = allSlas.filter(s => slasAtQty.includes(s));
  if (!availSlas.includes(selectedSla)) selectedSla = availSlas[0] || '';
  slaInput.value = selectedSla;

  // Render SLA radios
  if (availSlas.length > 0) {
   slaWrap.style.display = 'block';
   slaList.innerHTML = '';
   availSlas.forEach(s => {
    const lbl = document.createElement('label');
    lbl.className = `bc-sla-card ${selectedSla === s ? 'is-active' : ''}`;
    lbl.innerHTML = `<input type="radio" name="_sla_radio" ${selectedSla === s ? 'checked' : ''}><span>${s}</span>`;
    lbl.addEventListener('click', () => { selectedSla = s; calc(); });
    slaList.appendChild(lbl);
   });
  } else {
   slaWrap.style.display = 'none';
  }

  // Active tier list
  const posMins = [...new Set(rawTiers.filter(t => Number(t.price) > 0).map(t => Number(t.min)))].sort((a, b) => a - b);
  const activeTiers = [];
  posMins.forEach(m => {
   const cands = rawTiers.filter(t => Number(t.min) === m && Number(t.price) > 0);
   const pick = cands.find(t => t.sla === selectedSla) || cands[0];
   if (pick) activeTiers.push(pick);
  });

  const firstTierPrice = activeTiers.length
   ? Number((activeTiers.find(t => Number(t.min) === 1) || activeTiers[0]).price)
   : Number(sku.base_price || 0);
  let matchedTier = null;
  activeTiers.forEach(t => { if (effQty >= Number(t.min)) matchedTier = t; });
  const tierPrice = matchedTier ? Number(matchedTier.price) : firstTierPrice;

  // Render Wholesale Table
  const tiersWrap = document.getElementById('tiers-wrap');
  const tiersEl = document.getElementById('tiers');
  if (activeTiers.length) {
   tiersWrap.style.display = 'block';
   const uLabel = sku.unit || 'pcs';
   let html = `<div class="bc-tier bc-tier-head"><span>Jumlah (${uLabel})</span><span>Harga Satuan</span></div>`;
   activeTiers.forEach(t => {
    const isAct = matchedTier && Number(t.min) === Number(matchedTier.min);
    const range = (!t.max || Number(t.max) === 0) ? `≥ ${t.min} ${uLabel}` : (Number(t.min) === Number(t.max) ? `${t.min} ${uLabel}` : `${t.min} - ${t.max} ${uLabel}`);
    html += `<div class="bc-tier ${isAct ? 'is-active' : ''}"><span><b>${range}</b><small>${t.sla || ''}</small></span><b>${fmt(t.price)}</b></div>`;
   });
   tiersEl.innerHTML = html;
  } else {
   tiersWrap.style.display = 'none';
  }

  let unitBase = tierPrice;
  let origUnitBase = firstTierPrice;
  if (sku.calc_mode === 'cetak_buku') {
   unitBase = tierPrice * pageCount;
   origUnitBase = firstTierPrice * pageCount;
   const extraHint = document.getElementById('buku-calc-hint');
   if (pageCount > 1 && tierPrice > 0) {
    extraHint.textContent = `* Kalkulasi: Tambahan ${pageCount - 1} Lembar = + ${fmt((pageCount - 1) * tierPrice)} / buku`;
    extraHint.style.display = 'block';
   } else {
    extraHint.style.display = 'none';
   }
  } else if (sku.calc_mode === 'cetak_meteran') {
   unitBase = Math.round(tierPrice * billedArea);
   origUnitBase = Math.round(firstTierPrice * billedArea);
  }

  let roleDiscPerUnit = 0;
  let roleDiscLabel = '';
  const roleDisc = (customerTier !== 'reguler' && sku.discounts) ? sku.discounts[customerTier] : null;
  if (roleDisc && Number(roleDisc.value) > 0 && unitBase > 0) {
   if (roleDisc.type === 'persen') {
    roleDiscPerUnit = Math.round(unitBase * (Number(roleDisc.value) / 100));
    roleDiscLabel = `Diskon ${customerTier.charAt(0).toUpperCase()+customerTier.slice(1)} ${roleDisc.value}%`;
   } else {
    const mult = sku.calc_mode === 'cetak_meteran' ? billedArea : (sku.calc_mode === 'cetak_buku' ? pageCount : 1);
    roleDiscPerUnit = Math.round(Number(roleDisc.value) * mult);
    roleDiscLabel = `Diskon ${customerTier.charAt(0).toUpperCase()+customerTier.slice(1)}`;
   }
  }
  const discountedUnitBase = Math.max(0, unitBase - roleDiscPerUnit);

  // Finishings
  let finTotal = 0;
  const finRows = [];
  Object.values(selectedFin).forEach(f => {
   if (!f) return;
   const { price, type } = effectiveFinishingPrice(f, effQty);
   let costOnce = 0;
   if (type === 'persen') costOnce = (price / 100) * discountedUnitBase;
   else {
    costOnce = price;
    if (f.multiply_dim) {
     if (sku.calc_mode === 'cetak_meteran') costOnce *= billedArea;
     else if (sku.calc_mode === 'cetak_buku') costOnce *= pageCount;
    }
   }
   const lineFin = f.multiply_qty ? (costOnce * q) : costOnce;
   finTotal += lineFin;
   finRows.push({ name: f.name, costOnce: Math.round(costOnce), lineFin: Math.round(lineFin), perUnit: !!f.multiply_qty });
  });

  const isQuote = unitBase <= 0;
  const baseSub = discountedUnitBase * q;
  const grand = Math.round(baseSub + finTotal);
  const leadTxt = (matchedTier && matchedTier.sla) || selectedSla || '{{ max(1,(int)($product->lead_time_days?:1)) }} Hari';

  document.getElementById('sum-qty-label').textContent = `Harga (${q} ${sku.calc_mode === 'cetak_buku' ? 'buku' : sku.unit})`;
  const strikeEl = document.getElementById('sum-strike');
  const compareBase = Math.max(origUnitBase, unitBase);
  if (!isQuote && compareBase > discountedUnitBase) {
   strikeEl.textContent = fmt(compareBase);
   strikeEl.style.display = 'inline';
  } else {
   strikeEl.style.display = 'none';
  }
  document.getElementById('sum-unit').textContent = isQuote ? 'Konfirmasi Admin' : fmt(discountedUnitBase);

  const tierBadge = document.getElementById('sum-tier-badge');
  if (!isQuote && roleDiscPerUnit > 0) {
   document.getElementById('sum-tier-text').textContent = '✨ ' + roleDiscLabel;
   tierBadge.style.display = 'block';
  } else {
   tierBadge.style.display = 'none';
  }

  const finRow = document.getElementById('sum-fin-row');
  if (!isQuote && finTotal > 0) {
   finRow.style.display = 'flex';
   document.getElementById('sum-fin').textContent = '+ ' + fmt(finTotal);
  } else {
   finRow.style.display = 'none';
  }

  document.getElementById('sum-lead').textContent = leadTxt.toUpperCase();
  document.getElementById('estimate').textContent = isQuote ? 'Konfirmasi Admin' : fmt(grand);
  document.getElementById('mob-estimate').textContent = isQuote ? 'Hubungi Admin' : fmt(grand);

  const bdEl = document.getElementById('unit-breakdown');
  let bdHtml = `<div class="bc-breakdown-row"><span>Harga Dasar</span><b>${isQuote ? '—' : fmt(discountedUnitBase)}</b></div>`;
  finRows.forEach(fr => {
   bdHtml += `<div class="bc-breakdown-row"><span>${fr.name}${fr.perUnit ? '' : ' (sekali)'}</span><b>${fmt(fr.costOnce)}</b></div>`;
  });
  bdHtml += `<div class="bc-breakdown-row is-total"><span>Total Estimasi (${q})</span><b>${isQuote ? '—' : fmt(grand)}</b></div>`;
  bdEl.innerHTML = bdHtml;

  document.getElementById('quote-warning').style.display = isQuote ? 'block' : 'none';
  document.getElementById('btn-add-cart').style.display = isQuote ? 'none' : 'flex';
  document.getElementById('mob-add-cart').disabled = isQuote;
 }

 specSelect.addEventListener('change', () => { renderSecondaryVariants(); onSkuChanged(); });
 [lengthInput, widthInput, pageInput].forEach(el => {
  el.addEventListener('input', calc);
  el.addEventListener('change', calc);
 });
 qtyInput.addEventListener('input', () => { mobQtyInput.value = qtyInput.value; calc(); });
 qtyInput.addEventListener('blur', enforceQtyAndCalc);
 mobQtyInput.addEventListener('input', () => { qtyInput.value = mobQtyInput.value; calc(); });
 mobQtyInput.addEventListener('blur', enforceQtyAndCalc);
 document.getElementById('mob-qty-dec').addEventListener('click', () => {
  const sku = currentSku(); const min = minQtyFor(sku); const step = Number(sku.step_qty) || 1;
  qtyInput.value = Math.max(min, (parseInt(qtyInput.value, 10) || min) - step);
  enforceQtyAndCalc();
 });
 document.getElementById('mob-qty-inc').addEventListener('click', () => {
  const sku = currentSku(); const min = minQtyFor(sku); const step = Number(sku.step_qty) || 1;
  qtyInput.value = Math.max(min, (parseInt(qtyInput.value, 10) || min) + step);
  enforceQtyAndCalc();
 });

 document.getElementById('toggle-breakdown').addEventListener('click', () => {
  const bd = document.getElementById('unit-breakdown');
  bd.style.display = bd.style.display === 'none' ? 'block' : 'none';
 });

 // Design tabs
 const tabs = document.querySelectorAll('.bc-tab');
 const designTypeInput = document.getElementById('design_type');
 const fileInput = document.getElementById('design-file-input');
 const drop = document.getElementById('design-drop');
 const chip = document.getElementById('design-file-chip');
 tabs.forEach(btn => btn.addEventListener('click', () => {
  tabs.forEach(b => b.classList.remove('is-active'));
  btn.classList.add('is-active');
  const t = btn.dataset.tab;
  designTypeInput.value = t;
  document.getElementById('tab-upload').style.display = t === 'upload' ? 'block' : 'none';
  document.getElementById('tab-link').style.display = t === 'link' ? 'block' : 'none';
  document.getElementById('tab-email').style.display = t === 'email' ? 'block' : 'none';
 }));
 drop.addEventListener('click', () => fileInput.click());
 fileInput.addEventListener('change', () => {
  if (fileInput.files && fileInput.files[0]) {
   document.getElementById('design-file-name').textContent = fileInput.files[0].name;
   chip.style.display = 'flex';
   drop.style.display = 'none';
  }
 });
 document.getElementById('design-file-clear').addEventListener('click', () => {
  fileInput.value = '';
  chip.style.display = 'none';
  drop.style.display = 'flex';
 });

 renderSecondaryVariants();
 onSkuChanged();
})();
</script>
@endpush

@else
{{-- Legacy configurator fallback for simple admin-created products --}}
<div class="bc-detail">
 <div class="bc-panel"><div class="bc-detail-main">
  <div class="bc-detail-img">@if($product->image_url)<img src="{{ $product->image_url }}" alt="{{ $product->name }}">@else<div class="bc-ph bc-ph-lg"><b>{{ strtoupper(mb_substr($product->name,0,2)) }}</b><small>MDN PRINTING</small></div>@endif</div>
  <div>
   <h1 class="bc-pname">{{ $product->name }}</h1>
   <div class="bc-label">Info &amp; Deskripsi Produk</div><div class="bc-box"><p>Kategori: <b>{{ $product->category }}</b></p><div class="bc-desc">{{ $product->description ?: $product->short_description }}</div></div>
   @if($tiers)<div class="bc-label mt-4">Daftar Harga Grosir</div><div class="bc-tiers" id="tiers"><div class="bc-tier bc-tier-head"><span>Jumlah ({{ $product->unit }})</span><span>Harga satuan</span></div>@foreach($tiers as $t)<div class="bc-tier" data-min="{{ $t['min'] }}" data-max="{{ $t['max'] ?? '' }}"><span><b>{{ $t['max'] === null ? '≥ '.$t['min'] : $t['min'].' - '.$t['max'] }} {{ $product->unit }}</b><small>{{ $t['days'] }} hari</small></span><b>Rp {{ number_format($t['price'],0,',','.') }}</b></div>@endforeach</div>@endif
   <div class="bc-label mt-4">Konfigurasi Pesanan</div>
   <form method="POST" action="{{ route('cart.store',$product) }}" id="price-form" class="bc-box bc-config">@csrf
    @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
    @if(in_array($mode,['area','meter']) || ($opts['show_dimensions'] ?? false))<div class="bc-two"><div class="bc-field"><label for="width">Lebar (cm)</label><input class="bc-input calc-input" type="number" step="0.1" min="1" name="width_cm" id="width" value="100" required></div><div class="bc-field"><label for="height">Tinggi (cm)</label><input class="bc-input calc-input" type="number" step="0.1" min="1" name="height_cm" id="height" value="100" {{ $mode === 'area' ? 'required' : '' }}></div></div>@endif
    @if(count($materials))<div class="bc-field"><label for="material">{{ $opts['material_label'] ?? 'Pilihan bahan / spesifikasi' }}</label><select class="bc-select calc-input" name="material" id="material">@foreach($materials as $material)<option value="{{ $material }}">{{ $material }}</option>@endforeach</select></div>@endif
    @if(count($finishings))<div class="bc-field"><label for="finishing">{{ $opts['finishing_label'] ?? 'Finishing' }}</label><select class="bc-select calc-input" name="finishing" id="finishing">@foreach($finishings as $finishing)<option value="{{ $finishing }}">{{ $finishing }}</option>@endforeach</select></div>@endif
    <div class="bc-field"><label for="quantity">Jumlah pesanan ({{ $opts['quantity_label'] ?? $product->unit }})</label><input class="bc-input calc-input" type="number" name="quantity" id="quantity" min="1" max="10000" value="{{ $tiers[0]['min'] ?? 1 }}" required></div>
    @if($opts['sizes'] ?? false)<div class="bc-field"><label>Ukuran / varian</label><select class="bc-select" name="variant">@foreach($opts['sizes'] as $size)<option value="{{ $size }}">{{ $size }}</option>@endforeach</select></div>@endif
    <div class="bc-field"><label for="note">Catatan cetak</label><textarea class="bc-input" name="note" id="note" rows="3" maxlength="500" placeholder="Tuliskan ukuran, warna, sisi cetak, atau permintaan khusus.">{{ old('note') }}</textarea></div>
    <div class="bc-label mt-3">Estimasi pengerjaan</div><div class="bc-sla"><b id="sla-days">{{ $lead }} Hari</b></div>
    @if($needsQuote)<div class="alert alert-warning small">Harga bahan/varian ini belum diatur. Admin akan mengonfirmasi harga sebelum pesanan dapat dimasukkan ke keranjang.</div><button class="bc-btn mt-3" type="button" disabled>Menunggu harga dari admin</button>@else<button class="bc-btn mt-3" type="submit">Tambah Keranjang</button>@endif
   </form>
  </div>
 </div></div>
 <aside class="bc-side"><div class="bc-panel"><div class="bc-label">Ringkasan</div><div class="bc-sum-row"><span>Harga satuan</span><b id="sum-unit">{{ $needsQuote ? 'Konfirmasi Admin' : '—' }}</b></div><div class="bc-sum-row"><span>Estimasi waktu</span><b class="bc-warn-text" id="sum-lead">{{ $lead }} HARI</b></div><div class="bc-total"><small>Total estimasi</small><strong id="estimate">{{ $needsQuote ? 'Konfirmasi Admin' : '—' }}</strong></div><p class="muted small mb-0">Harga akhir dikonfirmasi admin sesuai spesifikasi dan jumlah.</p></div>
 <div class="bc-panel"><div class="bc-label">File Desain</div><div class="bc-drop"><span>Unggah file saat checkout</span></div><p class="bc-fmt">JPG, PNG, TIFF, PDF, CDR, AI, PSD, EPS, ZIP (maks {{ $maxMb }} MB).</p></div>
 <div class="bc-best"><h3>Layanan MDN Printing</h3><div><p><b>Cetak online</b><span>Pilih spesifikasi dari rumah.</span></p></div><div><p><b>Konfirmasi admin</b><span>Harga diperiksa sebelum pembayaran.</span></p></div><div><p><b>Pembayaran BCA</b><span>Transfer setelah total disetujui.</span></p></div></div></aside>
</div>
@if($relatedProducts->count())<section class="bc-section"><h2 class="bc-title">Produk Serupa</h2><div class="bc-row">@foreach($relatedProducts as $related)@include('partials.product-card',['product'=>$related])@endforeach</div></section>@endif
@push('scripts')
<script>
(() => {
 const form=document.getElementById('price-form'); if(!form) return;
 const needsQuote=@json($needsQuote); if(needsQuote) return;
 const base={{ (int)$product->price }}; const baseLead={{ max(1,(int)($product->lead_time_days?:1)) }};
 const tiers=@json($tiers); const mode=@json($mode); const materialPrices=@json($opts['material_prices'] ?? []); const finishPrices=@json($opts['finishing_prices'] ?? []); const fmt=n=>'Rp '+Math.ceil(n).toLocaleString('id-ID');
 function tierFor(q){let m=null;tiers.forEach(t=>{if(q>=t.min)m=t;});return m;}
 function calc(){const q=Math.max(1,parseInt(document.getElementById('quantity').value)||1);const tier=tierFor(q);let unitBase=tier?tier.price:base;const mat=document.getElementById('material')?.value;if(mat && Number(materialPrices[mat])>0)unitBase=Number(materialPrices[mat]);if(mode==='area'){const w=Number(document.getElementById('width')?.value)||0;const h=Number(document.getElementById('height')?.value)||0;unitBase=Math.ceil(unitBase*w*h/10000);}else if(mode==='meter' && document.getElementById('width')){unitBase=Math.ceil(unitBase*(Number(document.getElementById('width').value)||1)/100);}
 const fin=document.getElementById('finishing')?.value;const unit=Math.max(0,Math.ceil(unitBase)+Number(finishPrices[fin]||0));const days=tier?tier.days:baseLead;document.getElementById('sum-unit').textContent=fmt(unit);document.getElementById('estimate').textContent=fmt(unit*q);document.getElementById('sum-lead').textContent=days+' HARI';document.getElementById('sla-days').textContent=days+' Hari';document.querySelectorAll('#tiers .bc-tier[data-min]').forEach(row=>{const min=Number(row.dataset.min);const max=row.dataset.max===''?Infinity:Number(row.dataset.max);row.classList.toggle('is-active',q>=min&&q<=max);});}
 form.querySelectorAll('.calc-input').forEach(el=>{el.addEventListener('input',calc);el.addEventListener('change',calc);});calc();
})();
</script>
@endpush
@endif
@endsection
