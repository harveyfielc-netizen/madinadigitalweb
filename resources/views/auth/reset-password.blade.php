@extends('layouts.auth')
@section('title','Atur Ulang Password | MDN Printing')
@section('content')
<a class="au-back" href="{{ route('login') }}"><x-icon name="arrow-left" :size="14" /> Kembali ke login</a>
<main class="au-wrap">
    <form class="au-card" method="POST" action="{{ route('password.update') }}">@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="au-logo"><span>MDN</span><i></i></div>
        <h1 class="au-title">Password baru</h1>
        <p class="au-sub">Buat password baru untuk akun Anda.</p>

        <label class="au-label" for="email">Alamat email</label>
        <div class="au-field @error('email') is-invalid @enderror"><x-icon name="mail" :size="18" /><input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required></div>
        @error('email')<div class="au-error">{{ $message }}</div>@enderror

        <label class="au-label" for="password">Kata sandi baru</label>
        <div class="au-field @error('password') is-invalid @enderror"><x-icon name="lock" :size="18" /><input id="password" type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" autocomplete="new-password" required autofocus>
            <button class="au-eye" type="button" data-eye="password" aria-label="Tampilkan password"><span class="e-on"><x-icon name="eye" :size="18" /></span><span class="e-off"><x-icon name="eye-off" :size="18" /></span></button></div>
        @error('password')<div class="au-error">{{ $message }}</div>@enderror

        <button class="au-btn" type="submit">Simpan password</button>
    </form>
</main>
@endsection
