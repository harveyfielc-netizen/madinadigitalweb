@extends('layouts.auth')
@section('title','Daftar | MDN Printing')
@section('content')
<a class="au-back" href="{{ route('home') }}"><x-icon name="arrow-left" :size="14" /> Kembali</a>
<main class="au-wrap">
    <form class="au-card" method="POST" action="{{ route('register.submit') }}">@csrf
        <div class="au-logo"><span>MDN</span><i></i></div>

        <label class="au-label" for="name">Nama lengkap</label>
        <div class="au-field @error('name') is-invalid @enderror"><x-icon name="user" :size="18" /><input id="name" name="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" autocomplete="name" required autofocus></div>
        @error('name')<div class="au-error">{{ $message }}</div>@enderror

        <label class="au-label" for="email">Alamat email</label>
        <div class="au-field @error('email') is-invalid @enderror"><x-icon name="mail" :size="18" /><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="email@email.com" autocomplete="email" required></div>
        @error('email')<div class="au-error">{{ $message }}</div>@enderror

        <label class="au-label" for="phone">WhatsApp</label>
        <div class="au-field @error('phone') is-invalid @enderror"><x-icon name="phone" :size="18" /><input id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" placeholder="0812..." autocomplete="tel" required></div>
        @error('phone')<div class="au-error">{{ $message }}</div>@enderror

        <label class="au-label" for="password">Kata sandi</label>
        <div class="au-field @error('password') is-invalid @enderror"><x-icon name="lock" :size="18" /><input id="password" type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required>
            <button class="au-eye" type="button" data-eye="password" aria-label="Tampilkan password"><span class="e-on"><x-icon name="eye" :size="18" /></span><span class="e-off"><x-icon name="eye-off" :size="18" /></span></button></div>
        @error('password')<div class="au-error">{{ $message }}</div>@enderror

        <button class="au-btn" type="submit"><x-icon name="user-plus" :size="18" /> Buat akun</button>
        <p class="au-foot">Sudah punya akun? <a href="{{ route('login') }}">Masuk disini</a></p>
    </form>
</main>
@endsection
