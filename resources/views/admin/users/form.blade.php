@extends('admin.layout')
@section('title',$user->exists?'Edit Akun':'Tambah Akun')
@section('content')
<div class="admin-title"><div><span class="eyebrow">AKSES SISTEM</span><h1>{{ $user->exists?'Edit Akun':'Tambah Akun' }}</h1></div></div>
<form class="admin-panel" method="POST" action="{{ $user->exists?route('admin.users.update',$user):route('admin.users.store') }}">@csrf @if($user->exists)@method('PUT')@endif
<label class="form-label">Nama</label><input class="form-control mb-3" name="name" value="{{ old('name',$user->name) }}" required>
<label class="form-label">Email</label><input class="form-control mb-3" type="email" name="email" value="{{ old('email',$user->email) }}" required>
<label class="form-label">Nomor WhatsApp</label><input class="form-control mb-3" name="phone" value="{{ old('phone',$user->phone) }}">
<label class="form-label">Role</label><select class="form-select mb-3" name="role" required>@foreach(\App\Models\User::ROLES as $key=>$label)<option value="{{ $key }}" @selected(old('role',$user->role??'customer')===$key)>{{ $label }}</option>@endforeach</select>
<label class="form-label">Tier Diskon Pelanggan</label><select class="form-select mb-3" name="customer_tier">@foreach(\App\Models\User::CUSTOMER_TIERS as $key=>$label)<option value="{{ $key }}" @selected(old('customer_tier',$user->customer_tier??'reguler')===$key)>{{ $label }}</option>@endforeach</select>
<label class="form-label">{{ $user->exists?'Password baru (kosongkan jika tidak diganti)':'Password (minimal 10 karakter)' }}</label><input class="form-control mb-3" type="password" name="password" {{ $user->exists?'':'required' }} minlength="10">
<button class="btn btn-primary">Simpan</button> <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Batal</a></form>
@endsection
