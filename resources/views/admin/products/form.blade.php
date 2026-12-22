@extends('admin.layout')
@section('title',$product->exists?'Edit Produk':'Tambah Produk')
@section('content')
@php
    $opts = $product->product_options ?? [];
    $isSkuV2 = ($opts['version'] ?? 0) === 2 && !empty($opts['skus']);
@endphp
<div class="admin-title"><div><span class="eyebrow">KATALOG</span><h1>{{ $product->exists?'Edit Produk':'Tambah Produk' }}</h1></div><a class="btn-outline-dark" href="{{ route('admin.produk.index') }}">Kembali</a></div>
<form class="admin-panel admin-form" id="admin-product-form" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('admin.produk.update',$product) : route('admin.produk.store') }}">@csrf @if($product->exists) @method('PUT') @endif
<div class="row g-3">
 <div class="col-md-6"><label class="form-label">Nama produk *</label><input class="form-control" name="name" value="{{ old('name',$product->name) }}" required></div>
 <div class="col-md-6"><label class="form-label">Slug (opsional)</label><input class="form-control" name="slug" value="{{ old('slug',$product->slug) }}" placeholder="dibuat-otomatis-dari-nama"></div>
 <div class="col-md-6"><label class="form-label">Kategori *</label><input class="form-control" name="category" value="{{ old('category',$product->category) }}" required></div>
 <div class="col-md-3"><label class="form-label">Harga Mulai (Rp) *</label><input class="form-control" type="number" min="0" name="price" value="{{ old('price',$product->price ?? 0) }}" required></div>
 <div class="col-md-3"><label class="form-label">Satuan *</label><input class="form-control" name="unit" value="{{ old('unit',$product->unit ?? 'pcs') }}" required></div>
 <div class="col-12"><label class="form-label">Deskripsi singkat</label><input class="form-control" name="short_description" value="{{ old('short_description',$product->short_description) }}"></div>
 <div class="col-12"><label class="form-label">Deskripsi lengkap</label><textarea class="form-control" rows="3" name="description">{{ old('description',$product->description) }}</textarea></div>
 <div class="col-md-6"><label class="form-label">Upload gambar produk (JPG/PNG/WEBP/SVG maks 5 MB)</label><input class="form-control" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,.svg"></div>
 <div class="col-md-6"><label class="form-label">Atau URL gambar (opsional)</label><input class="form-control" name="image_url" value="{{ old('image_url',$product->image_url) }}"></div>
 <div class="col-md-3"><label class="form-label">Estimasi pengerjaan (hari) *</label><input class="form-control" type="number" min="1" max="60" name="lead_time_days" value="{{ old('lead_time_days',$product->lead_time_days ?? 1) }}" required></div>
 <div class="col-md-9 d-flex align-items-end gap-4 flex-wrap pb-2">
  <label><input type="checkbox" name="price_on_request" value="1" @checked(old('price_on_request',$product->price_on_request ?? false))> Harga perlu konfirmasi admin</label>
  <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$product->is_active ?? true))> Tampilkan produk</label>
  <label><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured',$product->is_featured ?? false))> Produk unggulan</label>
  @if($isSkuV2)<label><input type="checkbox" name="sync_starting_price" value="1" checked> Sinkronkan "Harga Mulai" otomatis dari SKU termurah</label>@endif
 </div>

 @if($isSkuV2)
 <div class="col-12 mt-4">
  <div class="border rounded-3 p-3 bg-light">
   <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
     <h2 class="h6 fw-bold mb-0">Editor Varian SKU &amp; Harga Grosir ({{ count($opts['skus']) }} SKU)</h2>
     <small class="text-muted">Ubah harga dasar, tier grosir, minimum order, atau berat tanpa perlu mengedit kode JSON mentah.</small>
    </div>
    <div class="d-flex gap-2">
     <input type="search" id="sku-search" class="form-control form-control-sm" style="width:220px" placeholder="Cari spesifikasi SKU...">
     <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-sku">+ Tambah SKU</button>
     <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-toggle-raw">JSON Lanjutan</button>
    </div>
   </div>

   <div class="table-responsive bg-white rounded border" style="max-height:460px;overflow:auto">
    <table class="table table-sm align-middle mb-0" id="sku-editor-table">
     <thead class="table-light sticky-top">
      <tr>
       <th>Spesifikasi / Nama SKU</th>
       <th style="width:90px">Satuan</th>
       <th style="width:80px">Min</th>
       <th style="width:85px">Kelipatan</th>
       <th style="width:90px">Berat (g)</th>
       <th style="width:120px">Harga Dasar</th>
       <th style="width:140px">Tier Grosir</th>
       <th style="width:95px">Aksi</th>
      </tr>
     </thead>
     <tbody id="sku-tbody"></tbody>
    </table>
   </div>
   <div class="d-flex justify-content-between align-items-center mt-2 small text-muted">
    <span id="sku-page-info"></span>
    <div class="d-flex gap-1">
     <button type="button" class="btn btn-sm btn-outline-secondary" id="sku-prev">←</button>
     <button type="button" class="btn btn-sm btn-outline-secondary" id="sku-next">→</button>
    </div>
   </div>
  </div>
 </div>

 <div class="col-12" id="raw-json-wrap" style="display:none">
  <label class="form-label">Konfigurasi JSON Lanjutan (terisi otomatis oleh editor visual)</label>
  <textarea class="form-control font-monospace" rows="8" name="product_options_json" id="product_options_json">{{ old('product_options_json', json_encode($opts, JSON_UNESCAPED_UNICODE)) }}</textarea>
  @error('product_options_json')<div class="text-danger small">{{ $message }}</div>@enderror
 </div>
 @else
 <div class="col-12"><label class="form-label">Harga grosir bertingkat (opsional)</label><textarea class="form-control" rows="5" name="price_tiers_text" placeholder="1|10|15000|1&#10;11|49|13000|1&#10;100||10000|2">{{ old('price_tiers_text',$product->tiersAsText()) }}</textarea><small class="text-muted">Satu baris per tingkat: <code>min|maks|harga per satuan|hari</code>. Kosongkan maks untuk "ke atas". Jika kosong, dipakai harga dasar.</small>@error('price_tiers_text')<div class="text-danger small mt-1">{{ $message }}</div>@enderror</div>
 <div class="col-12"><label class="form-label">Konfigurasi kalkulator produk (JSON)</label><textarea class="form-control font-monospace" rows="8" name="product_options_json" placeholder='{"dimension_mode":"sheet","material_label":"Pilihan bahan","materials":["HVS","Art Paper 150 gsm"],"finishings":["Tanpa finishing","Laminasi doff"],"material_prices":{"HVS":1000,"Art Paper 150 gsm":2500},"finishing_prices":{"Laminasi doff":500},"manual_quote":false}'>{{ old('product_options_json', json_encode($opts, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) }}</textarea>@error('product_options_json')<div class="text-danger small">{{ $message }}</div>@enderror</div>
 @endif
</div>
<button class="btn-primary mt-4" type="submit">Simpan Produk</button>
</form>

@if($isSkuV2)
<!-- Modal Edit Tier Grosir & Diskon per SKU -->
<div class="modal fade" id="tierModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-lg modal-dialog-centered">
  <div class="modal-content">
   <div class="modal-header">
    <h5 class="modal-title" id="tierModalTitle">Atur Tier Harga Grosir</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
   </div>
   <div class="modal-body">
    <div class="row g-2 mb-3">
     <div class="col-md-6"><label class="form-label small">Diskon Member (%)</label><input type="number" step="0.5" min="0" max="90" class="form-control form-control-sm" id="modal-disc-member"></div>
     <div class="col-md-6"><label class="form-label small">Diskon Reseller (%)</label><input type="number" step="0.5" min="0" max="90" class="form-control form-control-sm" id="modal-disc-reseller"></div>
    </div>
    <table class="table table-sm align-middle">
     <thead><tr><th>Min</th><th>Maks (0=ke atas)</th><th>Harga (Rp)</th><th>Estimasi SLA</th><th></th></tr></thead>
     <tbody id="modal-tier-tbody"></tbody>
    </table>
    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-add-tier">+ Tambah Baris Tier</button>
   </div>
   <div class="modal-footer">
    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
    <button type="button" class="btn btn-primary btn-sm" id="btn-save-tiers">Terapkan Tier</button>
   </div>
  </div>
 </div>
</div>

<script>
(() => {
 const jsonArea = document.getElementById('product_options_json');
 const form = document.getElementById('admin-product-form');
 if (!jsonArea || !form) return;

 let opts = {};
 try { opts = JSON.parse(jsonArea.value || '{}'); } catch (e) { opts = {}; }
 if (!Array.isArray(opts.skus)) opts.skus = [];

 let search = '';
 let page = 1;
 const perPage = 25;
 let editingIdx = null;
 let tierModalObj = null;

 const tbody = document.getElementById('sku-tbody');
 const pageInfo = document.getElementById('sku-page-info');

 function syncJson() {
  jsonArea.value = JSON.stringify(opts);
 }

 function filteredIndices() {
  const q = search.trim().toLowerCase();
  const out = [];
  opts.skus.forEach((s, i) => {
   if (!q || (s.name || '').toLowerCase().includes(q) || (s.spec || '').toLowerCase().includes(q)) {
    out.push(i);
   }
  });
  return out;
 }

 function renderTable() {
  const indices = filteredIndices();
  const totalPages = Math.max(1, Math.ceil(indices.length / perPage));
  if (page > totalPages) page = totalPages;
  const start = (page - 1) * perPage;
  const slice = indices.slice(start, start + perPage);

  tbody.innerHTML = '';
  slice.forEach(idx => {
   const s = opts.skus[idx];
   const tr = document.createElement('tr');
   tr.innerHTML = `
    <td><input class="form-control form-control-sm sku-spec" value="${(s.spec||'').replace(/"/g,'&quot;')}" placeholder="Spesifikasi"><small class="text-muted">${s.name || ''}</small></td>
    <td><input class="form-control form-control-sm sku-unit" value="${(s.unit||'pcs').replace(/"/g,'&quot;')}"></td>
    <td><input type="number" min="1" class="form-control form-control-sm sku-min" value="${s.min_qty||1}"></td>
    <td><input type="number" min="1" class="form-control form-control-sm sku-step" value="${s.step_qty||1}"></td>
    <td><input type="number" min="0" class="form-control form-control-sm sku-weight" value="${s.weight_grams??100}"></td>
    <td><input type="number" min="0" class="form-control form-control-sm sku-price" value="${s.base_price||0}"></td>
    <td><button type="button" class="btn btn-sm btn-outline-primary w-100 btn-edit-tiers">${(s.tiers||[]).length} tier · Atur</button></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger btn-del-sku">Hapus</button></td>
   `;
   tr.querySelector('.sku-spec').addEventListener('change', e => {
    s.spec = e.target.value;
    s.name = s.spec + (s.options && Object.keys(s.options).length ? ' - ' + Object.values(s.options).join(' - ') : '');
    syncJson();
   });
   tr.querySelector('.sku-unit').addEventListener('change', e => { s.unit = e.target.value || 'pcs'; syncJson(); });
   tr.querySelector('.sku-min').addEventListener('change', e => { s.min_qty = Math.max(1, parseInt(e.target.value,10)||1); syncJson(); });
   tr.querySelector('.sku-step').addEventListener('change', e => { s.step_qty = Math.max(1, parseInt(e.target.value,10)||1); syncJson(); });
   tr.querySelector('.sku-weight').addEventListener('change', e => { s.weight_grams = Math.max(0, parseInt(e.target.value,10)||0); syncJson(); });
   tr.querySelector('.sku-price').addEventListener('change', e => { s.base_price = Math.max(0, parseInt(e.target.value,10)||0); syncJson(); });
   tr.querySelector('.btn-edit-tiers').addEventListener('click', () => openTierModal(idx));
   tr.querySelector('.btn-del-sku').addEventListener('click', () => {
    if (opts.skus.length <= 1) { alert('Minimal harus tersisa 1 SKU.'); return; }
    opts.skus.splice(idx, 1);
    syncJson();
    renderTable();
   });
   tbody.appendChild(tr);
  });

  pageInfo.textContent = `Menampilkan ${slice.length} dari ${indices.length} SKU (Halaman ${page}/${totalPages})`;
 }

 function openTierModal(idx) {
  editingIdx = idx;
  const s = opts.skus[idx];
  document.getElementById('tierModalTitle').textContent = 'Tier Grosir: ' + (s.name || s.spec);
  document.getElementById('modal-disc-member').value = s.discounts?.member?.value ?? 0;
  document.getElementById('modal-disc-reseller').value = s.discounts?.reseller?.value ?? 0;

  const mtbody = document.getElementById('modal-tier-tbody');
  mtbody.innerHTML = '';
  (s.tiers || []).forEach(t => addTierRow(t));
  if (!(s.tiers || []).length) addTierRow({ min: s.min_qty || 1, max: null, price: s.base_price || 0, sla: '1 Hari' });

  tierModalObj = bootstrap.Modal.getOrCreateInstance(document.getElementById('tierModal'));
  tierModalObj.show();
 }

 function addTierRow(t = { min: 1, max: null, price: 0, sla: '1 Hari' }) {
  const mtbody = document.getElementById('modal-tier-tbody');
  const tr = document.createElement('tr');
  tr.innerHTML = `
   <td><input type="number" min="1" class="form-control form-control-sm t-min" value="${t.min||1}"></td>
   <td><input type="number" min="0" class="form-control form-control-sm t-max" value="${t.max||0}"></td>
   <td><input type="number" min="0" class="form-control form-control-sm t-price" value="${t.price||0}"></td>
   <td><input type="text" class="form-control form-control-sm t-sla" value="${(t.sla||'1 Hari').replace(/"/g,'&quot;')}"></td>
   <td><button type="button" class="btn btn-sm btn-outline-danger t-del">×</button></td>
  `;
  tr.querySelector('.t-del').addEventListener('click', () => tr.remove());
  mtbody.appendChild(tr);
 }

 document.getElementById('btn-add-tier').addEventListener('click', () => addTierRow());
 document.getElementById('btn-save-tiers').addEventListener('click', () => {
  if (editingIdx === null) return;
  const s = opts.skus[editingIdx];
  const rows = [...document.querySelectorAll('#modal-tier-tbody tr')];
  s.tiers = rows.map(r => {
   const maxVal = parseInt(r.querySelector('.t-max').value, 10) || 0;
   return {
    min: Math.max(1, parseInt(r.querySelector('.t-min').value, 10) || 1),
    max: maxVal > 0 ? maxVal : null,
    price: Math.max(0, parseInt(r.querySelector('.t-price').value, 10) || 0),
    sla: r.querySelector('.t-sla').value.trim() || '1 Hari',
   };
  }).filter(t => t.price > 0).sort((a, b) => a.min - b.min);

  const memVal = parseFloat(document.getElementById('modal-disc-member').value) || 0;
  const resVal = parseFloat(document.getElementById('modal-disc-reseller').value) || 0;
  s.discounts = s.discounts || {};
  if (memVal > 0) s.discounts.member = { type: 'persen', value: memVal }; else delete s.discounts.member;
  if (resVal > 0) s.discounts.reseller = { type: 'persen', value: resVal }; else delete s.discounts.reseller;

  syncJson();
  renderTable();
  tierModalObj?.hide();
 });

 document.getElementById('btn-add-sku').addEventListener('click', () => {
  const newId = 'SKU-' + Date.now();
  opts.skus.unshift({
   id: newId,
   spec: 'Varian Baru',
   options: {},
   name: 'Varian Baru',
   unit: opts.skus[0]?.unit || 'pcs',
   calc_mode: 'standard',
   min_qty: 1,
   step_qty: 1,
   weight_grams: 100,
   base_price: 10000,
   description: '',
   tiers: [{ min: 1, max: null, price: 10000, sla: '1 Hari' }],
   finishings: {},
   discounts: {},
  });
  page = 1;
  syncJson();
  renderTable();
 });

 document.getElementById('sku-search').addEventListener('input', e => { search = e.target.value; page = 1; renderTable(); });
 document.getElementById('sku-prev').addEventListener('click', () => { if (page > 1) { page--; renderTable(); } });
 document.getElementById('sku-next').addEventListener('click', () => {
  const total = Math.max(1, Math.ceil(filteredIndices().length / perPage));
  if (page < total) { page++; renderTable(); }
 });
 document.getElementById('btn-toggle-raw').addEventListener('click', () => {
  const w = document.getElementById('raw-json-wrap');
  w.style.display = w.style.display === 'none' ? 'block' : 'none';
 });

 form.addEventListener('submit', () => {
  if (document.getElementById('raw-json-wrap').style.display === 'none') {
   syncJson();
  }
 });

 renderTable();
})();
</script>
@endif
@endsection
