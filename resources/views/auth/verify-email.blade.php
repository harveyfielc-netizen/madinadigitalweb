@extends('layouts.auth')
@section('title','Verifikasi Email | MDN Printing')
@section('content')
<a class="au-back" href="{{ route('home') }}"><x-icon name="arrow-left" :size="14" /> Kembali ke toko</a>
<main class="au-wrap">
    <section class="au-card">
        <div class="au-logo"><span>MDN</span><i></i></div>
        <h1 class="h4 fw-bold">Verifikasi email Anda</h1>
        <p class="text-muted">Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Verifikasi email sebelum melanjutkan checkout.</p>
        @if(session('success'))<div class="au-ok">{{ session('success') }}</div>@endif
        @if(session('status'))<div class="au-ok">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('verification.send') }}">@csrf
            <button class="au-btn" type="submit">Kirim ulang tautan verifikasi</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf
            <button class="au-btn" type="submit">Keluar</button>
        </form>
    </section>
</main>
@endsection
