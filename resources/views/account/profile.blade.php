@extends('layouts.app')
@section('title','Profil & Buku Alamat | MDN Printing')
@section('content')
@php
    $tier = $user->effectiveCustomerTier();
    $tierLabel = \App\Models\User::CUSTOMER_TIERS[$tier] ?? 'Reguler';
@endphp
<section class="page-heading">
 <div class="container">
  <div class="breadcrumb-line"><a href="{{ route('home') }}">Beranda</a><span>/</span><span>Profil &amp; Alamat</span></div>
  <h1>Profil &amp; Buku Alamat</h1>
  <p>Lengkapi data kontak dan alamat pengiriman agar checkout dan perhitungan ongkir berjalan otomatis.</p>
 </div>
</section>

<section class="section-pad">
 <div class="container checkout-grid">
  <div class="form-panel">
   <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h2 class="mb-0">Informasi Akun</h2>
    <span class="status-pill">Tier: {{ $tierLabel }}</span>
   </div>
   <form method="POST" action="{{ route('account.profile.update') }}">
    @csrf @method('PATCH')
    <label class="form-label">Nama lengkap *</label>
    <input class="form-control" name="name" value="{{ old('name', $user->name) }}" required>
    <label class="form-label mt-3">Email</label>
    <input class="form-control" value="{{ $user->email }}" disabled>
    <label class="form-label mt-3">Nomor WhatsApp aktif *</label>
    <input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}" required>
    <button class="btn-primary mt-3" type="submit">Simpan Profil</button>
   </form>

   <hr class="my-4">
   <h2>Tambah Alamat Baru</h2>
   <form method="POST" action="{{ route('account.addresses.store') }}">
    @csrf
    @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
    <div class="row g-2">
     <div class="col-md-4"><label class="form-label">Label Alamat *</label><input class="form-control" name="label" placeholder="Rumah / Kantor" value="{{ old('label', 'Rumah') }}" required></div>
     <div class="col-md-4"><label class="form-label">Nama Penerima *</label><input class="form-control" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required></div>
     <div class="col-md-4"><label class="form-label">No. WhatsApp *</label><input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}" required></div>
    </div>
    <div class="row g-2 mt-2">
     <div class="col-md-6">
      <label class="form-label">Wilayah Ongkir *</label>
      <select class="form-select" name="region_code" required>
       @foreach($regions as $code => $info)
        <option value="{{ $code }}" @selected(old('region_code') === $code)>{{ $info['label'] }}</option>
       @endforeach
      </select>
     </div>
     <div class="col-md-4"><label class="form-label">Kota / Kecamatan *</label><input class="form-control" name="city_name" placeholder="Contoh: Gubeng, Surabaya" value="{{ old('city_name') }}" required></div>
     <div class="col-md-2"><label class="form-label">Kode Pos</label><input class="form-control" name="postal_code" value="{{ old('postal_code') }}"></div>
    </div>
    <label class="form-label mt-3">Alamat Lengkap (Jalan, RT/RW, Patokan) *</label>
    <textarea class="form-control" name="full_address" rows="2" required>{{ old('full_address') }}</textarea>
    <label class="d-flex align-items-center gap-2 mt-3 small">
     <input type="checkbox" name="is_default" value="1" @checked(!$addresses->count())> Jadikan alamat utama
    </label>
    <button class="btn-primary mt-3" type="submit">Simpan Alamat</button>
   </form>
  </div>

  <aside class="form-panel">
   <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Alamat Tersimpan ({{ $addresses->count() }})</h2>
    <a class="text-link small fw-bold" href="{{ route('account.orders') }}">Pesanan Saya →</a>
   </div>
   @forelse($addresses as $addr)
    <div class="border rounded-3 p-3 mb-3 {{ $addr->is_default ? 'border-primary' : '' }}">
     <div class="d-flex justify-content-between align-items-start gap-2">
      <div>
       <b>{{ $addr->label }}</b>
       @if($addr->is_default)<span class="status-pill ms-1">Utama</span>@endif
       <div class="small fw-semibold mt-1">{{ $addr->recipient_name }} · {{ $addr->phone }}</div>
       <div class="small text-muted">{{ $addr->full_address }}</div>
       <div class="small text-muted">{{ $addr->city_name }} {{ $addr->postal_code }} ({{ $regions[$addr->region_code]['label'] ?? $addr->region_code }})</div>
      </div>
     </div>
     <div class="d-flex gap-2 mt-2">
      @unless($addr->is_default)
       <form method="POST" action="{{ route('account.addresses.default', $addr) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-primary">Jadikan Utama</button></form>
      @endunless
      <form method="POST" action="{{ route('account.addresses.destroy', $addr) }}" onsubmit="return confirm('Hapus alamat ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
     </div>
    </div>
   @empty
    <div class="empty-state p-4"><p class="mb-0">Belum ada alamat tersimpan. Tambahkan alamat untuk mempermudah checkout.</p></div>
   @endforelse
  </aside>
 </div>
</section>
@endsection
