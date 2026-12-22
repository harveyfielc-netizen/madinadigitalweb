@extends('layouts.auth')
@section('title','Lupa Password | MDN Printing')
@section('content')
<a class="au-back" href="{{ route('login') }}"><x-icon name="arrow-left" :size="14" /> Kembali ke login</a>
<main class="au-wrap">
    <form class="au-card" method="POST" action="{{ route('password.email') }}">@csrf
        <div class="au-logo"><span>MDN</span><i></i></div>
        <h1 class="au-title">Lupa password</h1>
        <p class="au-sub">Masukkan alamat email Anda dan kami akan mengirimkan tautan untuk mengatur ulang password.</p>
        @if(session('status'))<div class="au-ok">{{ session('status') }}</div>@endif

        <label class="au-label" for="email">Alamat email</label>
        <div class="au-field @error('email') is-invalid @enderror"><x-icon name="mail" :size="18" /><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="email" required autofocus></div>
        @error('email')<div class="au-error">{{ $message }}</div>@enderror

        <button class="au-btn" type="submit">Kirim link reset <x-icon name="send" :size="18" /></button>
    </form>
</main>
@endsection
