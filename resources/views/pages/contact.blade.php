@extends('layouts.app')
@section('title','Kontak | MDN Printing')
@section('content')
<section class="page-heading"><div class="container"><h1>Hubungi MDN Printing</h1><p>Konsultasikan kebutuhan cetak Anda bersama tim kami.</p></div></section>
<section class="section-pad"><div class="container contact-grid"><div><span class="eyebrow">KAMI SIAP MEMBANTU</span><h2>Ada kebutuhan cetak yang ingin didiskusikan?</h2><p class="muted">Hubungi kami melalui WhatsApp atau kirim pesan menggunakan formulir berikut.</p><div class="contact-card"><b>WhatsApp</b><a href="https://wa.me/6285196178275">0851-9617-8275</a></div><div class="contact-card"><b>Email</b><a href="mailto:mdnprinting51@gmail.com">mdnprinting51@gmail.com</a></div><div class="contact-card"><b>Lokasi</b><span>Pasuruan, Jawa Timur</span></div></div>
<form class="form-panel" method="POST" action="{{ route('contact.store') }}">@csrf<h2>Kirim Pesan</h2>
@if($errors->any())<div class="alert alert-danger" role="alert">Periksa kembali data yang ditandai di bawah ini.</div>@endif
<label class="form-label" for="contact-name">Nama *</label><input class="form-control @error('name') is-invalid @enderror" id="contact-name" name="name" value="{{ old('name') }}" aria-describedby="contact-name-error" required>@error('name')<div class="invalid-feedback" id="contact-name-error">{{ $message }}</div>@enderror
<label class="form-label mt-3" for="contact-email">Email *</label><input class="form-control @error('email') is-invalid @enderror" type="email" id="contact-email" name="email" value="{{ old('email') }}" aria-describedby="contact-email-error" required>@error('email')<div class="invalid-feedback" id="contact-email-error">{{ $message }}</div>@enderror
<label class="form-label mt-3" for="contact-phone">Nomor WhatsApp</label><input class="form-control @error('phone') is-invalid @enderror" id="contact-phone" name="phone" value="{{ old('phone') }}" aria-describedby="contact-phone-error">@error('phone')<div class="invalid-feedback" id="contact-phone-error">{{ $message }}</div>@enderror
<label class="form-label mt-3" for="contact-message">Pesan *</label><textarea class="form-control @error('message') is-invalid @enderror" id="contact-message" rows="5" name="message" aria-describedby="contact-message-error" required>{{ old('message') }}</textarea>@error('message')<div class="invalid-feedback" id="contact-message-error">{{ $message }}</div>@enderror
<button class="btn-primary mt-3" type="submit">Kirim Pesan</button></form></div></section>
@endsection
