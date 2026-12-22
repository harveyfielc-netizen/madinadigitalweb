<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $headline }}</title></head>
<body style="font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:24px;color:#1e293b">
 <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;padding:28px;border:1px solid #e2e8f0">
  <div style="font-size:18px;font-weight:800;color:#2563eb;margin-bottom:8px">MDN PRINTING</div>
  <h2 style="margin:0 0 12px;font-size:20px;color:#0f172a">{{ $headline }}</h2>
  <p style="margin:0 0 16px;line-height:1.6">{{ $intro }}</p>

  <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px;margin-bottom:16px;font-size:14px">
   <div><strong>Kode Transaksi:</strong> {{ $order->order_number }}</div>
   <div><strong>Status Pesanan:</strong> {{ $order->status }}</div>
   <div><strong>Status Pembayaran:</strong> {{ strtoupper($order->payment_status ?? 'unpaid') }}</div>
   <div><strong>Total Tagihan:</strong> {{ $order->formatted_total }}</div>
   @if($order->shipping_courier)
    <div><strong>Pengiriman:</strong> {{ $order->shipping_courier }}@if($order->shipping_service) ({{ $order->shipping_service }})@endif</div>
   @endif
   @if($order->tracking_number)
    <div><strong>Nomor Resi:</strong> {{ $order->tracking_number }}</div>
   @endif
  </div>

  <p style="margin:0 0 16px;font-size:13px;color:#475569">
   Anda dapat melihat detail pesanan dan mengunduh invoice melalui halaman pesanan Anda:
  </p>
  <a href="{{ route('account.orders.show', ['order' => $order->order_number]) }}"
     style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;font-size:14px">
   Lihat Detail Pesanan
  </a>
 </div>
</body>
</html>
