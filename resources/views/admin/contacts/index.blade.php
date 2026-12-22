@extends('admin.layout')
@section('title','Pesan Kontak Masuk')
@section('content')
<div class="admin-title">
 <div>
  <span class="eyebrow">INBOX PELANGGAN</span>
  <h1>Pesan Kontak ({{ $unreadCount }} belum dibaca)</h1>
  <p>Pesan pertanyaan dan konsultasi cetak dari halaman Kontak website.</p>
 </div>
</div>

@forelse($messages as $msg)
@php
    $waDigits = preg_replace('/\D+/', '', (string) $msg->phone);
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    }
@endphp
<div class="admin-panel mb-3 {{ !$msg->is_read ? 'border-primary' : '' }}">
 <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
  <div>
   <b>{{ $msg->name }}</b>
   @if(!$msg->is_read)<span class="badge bg-primary ms-1">Baru</span>@else<span class="badge bg-secondary-subtle text-secondary ms-1">Sudah dibaca</span>@endif
   <div class="small text-muted">{{ $msg->email }} @if($msg->phone)· {{ $msg->phone }}@endif · {{ $msg->created_at->format('d/m/Y H:i') }}</div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
   @if($waDigits)
    <a class="btn btn-sm btn-outline-success" href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode('Halo '.$msg->name.', kami dari MDN Printing menindaklanjuti pesan Anda.') }}" target="_blank" rel="noopener">Balas WhatsApp</a>
   @endif
   <a class="btn btn-sm btn-outline-primary" href="mailto:{{ $msg->email }}?subject={{ rawurlencode('Balasan MDN Printing') }}">Balas Email</a>
   <form method="POST" action="{{ route('admin.contacts.read', $msg) }}">@csrf @method('PATCH')
    <button class="btn btn-sm btn-outline-secondary" type="submit">{{ $msg->is_read ? 'Tandai Belum Dibaca' : 'Tandai Sudah Dibaca' }}</button>
   </form>
   <form method="POST" action="{{ route('admin.contacts.destroy', $msg) }}" onsubmit="return confirm('Hapus pesan ini?')">@csrf @method('DELETE')
    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
   </form>
  </div>
 </div>
 <div class="mt-3 p-3 rounded bg-light small" style="white-space:pre-line">{{ $msg->message }}</div>
</div>
@empty
<div class="admin-panel">Belum ada pesan kontak masuk.</div>
@endforelse
{{ $messages->links() }}
@endsection
