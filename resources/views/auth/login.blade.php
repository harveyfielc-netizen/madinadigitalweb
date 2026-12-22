@extends('layouts.auth')
@section('title','Masuk | MDN Printing')
@section('content')
<a class="au-back" href="{{ route('home') }}"><x-icon name="arrow-left" :size="14" /> Kembali</a>
<main class="au-wrap">
    <form class="au-card" method="POST" action="{{ route('login.submit') }}">@csrf
        <div class="au-logo"><span>MDN</span><i></i></div>
        @if(session('error'))<div class="au-alert">{{ session('error') }}</div>@endif
        @if(session('status'))<div class="au-ok">{{ session('status') }}</div>@endif

        <label class="au-label" for="email">Alamat email</label>
        <div class="au-field @error('email') is-invalid @enderror"><x-icon name="mail" :size="18" /><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus></div>
        @error('email')<div class="au-error">{{ $message }}</div>@enderror

        <div class="au-row"><label class="au-label" for="password">Kata sandi</label><a href="{{ route('password.request') }}">Lupa?</a></div>
        <div class="au-field @error('password') is-invalid @enderror"><x-icon name="lock" :size="18" /><input id="password" type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
            <button class="au-eye" type="button" data-eye="password" aria-label="Tampilkan password"><span class="e-on"><x-icon name="eye" :size="18" /></span><span class="e-off"><x-icon name="eye-off" :size="18" /></span></button></div>
        @error('password')<div class="au-error">{{ $message }}</div>@enderror

        <button class="au-btn" type="submit">Masuk akun <x-icon name="log-in" :size="18" /></button>
        <p class="au-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </form>
</main>
@endsection
