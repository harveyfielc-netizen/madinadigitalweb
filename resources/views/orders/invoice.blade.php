<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }} | MDN Printing</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#f1f5f9;color:#0f172a;font-family:'Inter',Arial,sans-serif;font-size:14px}
        .inv-sheet{max-width:860px;margin:28px auto;background:#fff;border-radius:16px;padding:36px;box-shadow:0 10px 30px rgba(15,23,42,.08)}
        .inv-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;border-bottom:2px solid #e2e8f0;padding-bottom:20px;margin-bottom:24px}
        .inv-brand{font-size:22px;font-weight:900;color:#2563eb;letter-spacing:-.02em}
        .inv-badge{display:inline-block;padding:5px 12px;border-radius:999px;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.06em}
        .inv-paid{background:#dcfce7;color:#15803d}
        .inv-unpaid{background:#fef3c7;color:#b45309}
        .inv-table th{font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:#64748b;background:#f8fafc}
        @media print{
            body{background:#fff}
            .inv-sheet{margin:0;box-shadow:none;padding:12px;border-radius:0}
            .no-print{display:none !important}
        }
    </style>
</head>
<body>
@php
    $isPaid = in_array($order->payment_status, ['paid', 'settlement', 'capture'], true);
@endphp
<div class="inv-sheet">
    <div class="no-print d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">← Kembali</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold">Cetak / Simpan PDF</button>
    </div>

    <div class="inv-head">
        <div>
            <div class="inv-brand">MDN PRINTING</div>
            <div class="small text-muted mt-1">Digital Printing &amp; Custom Printing</div>
            <div class="small text-muted">Pasuruan, Jawa Timur · WhatsApp: 0851-9617-8275</div>
            <div class="small text-muted">Email: mdnprinting51@gmail.com</div>
        </div>
        <div class="text-end">
            <h1 class="h4 fw-bold mb-1">INVOICE PESANAN</h1>
            <div class="fw-bold text-primary">INV / {{ $order->order_number }}</div>
            <div class="small text-muted">Tanggal: {{ $order->created_at->format('d/m/Y H:i') }}</div>
            <div class="mt-2">
                <span class="inv-badge {{ $isPaid ? 'inv-paid' : 'inv-unpaid' }}">
                    {{ $isPaid ? 'LUNAS' : strtoupper($order->payment_status ?? 'BELUM LUNAS') }}
                </span>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="small text-uppercase text-muted fw-bold mb-1">Ditagihkan Kepada</div>
            <div class="fw-bold">{{ $order->customer_name }}</div>
            <div class="small">{{ $order->customer_phone }} @if($order->customer_email)· {{ $order->customer_email }}@endif</div>
            <div class="small text-muted mt-1">{{ $order->shipping_address }}</div>
        </div>
        <div class="col-md-6 text-md-end">
            <div class="small text-uppercase text-muted fw-bold mb-1">Info Pengiriman &amp; Pembayaran</div>
            <div class="small">Status Pesanan: <b>{{ $order->status }}</b></div>
            <div class="small">Metode Bayar: <b>{{ $order->payment_method === 'midtrans' ? 'Online (Midtrans)' : 'Transfer Bank BCA' }}</b></div>
            @if($order->shipping_courier)
                <div class="small">Kurir: <b>{{ $order->shipping_courier }}</b>@if($order->shipping_service) ({{ $order->shipping_service }})@endif</div>
            @endif
            @if($order->tracking_number)
                <div class="small">Nomor Resi: <b class="text-primary">{{ $order->tracking_number }}</b></div>
            @endif
        </div>
    </div>

    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle inv-table mb-0">
            <thead>
                <tr>
                    <th>Produk &amp; Spesifikasi</th>
                    <th class="text-center" style="width:110px">Jumlah</th>
                    <th class="text-end" style="width:140px">Harga/Unit</th>
                    <th class="text-end" style="width:150px">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    @php $spec = $item->specifications ?? []; @endphp
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $item->product_name }}</div>
                            <div class="small text-muted">
                                {{ $spec['material'] ?? '' }}
                                @if(!empty($spec['finishing']) && $spec['finishing'] !== 'Tanpa finishing') · {{ $spec['finishing'] }}@endif
                                @if(!empty($spec['sla'])) · {{ $spec['sla'] }}@endif
                            </div>
                            @if(!empty($spec['note']))
                                <div class="small text-muted">Catatan: {{ $spec['note'] }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->quantity }} {{ $spec['unit'] ?? 'pcs' }}</td>
                        <td class="text-end">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <div class="d-flex justify-content-between py-1">
                <span class="text-muted">Subtotal Produk</span>
                <b>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</b>
            </div>
            <div class="d-flex justify-content-between py-1">
                <span class="text-muted">Ongkos Kirim</span>
                <b>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</b>
            </div>
            <hr class="my-2">
            <div class="d-flex justify-content-between py-1 fs-5 fw-bold text-primary">
                <span>Total Tagihan</span>
                <span>{{ $order->formatted_total }}</span>
            </div>
        </div>
    </div>

    @unless($isPaid)
        <div class="alert alert-light border mt-4 mb-0 small">
            <b>Instruksi Pembayaran Transfer Bank BCA:</b><br>
            No. Rekening: <b>{{ config('bank_transfer.account_number') }}</b> a.n. <b>{{ config('bank_transfer.account_holder') }}</b>.
            Cantumkan kode <b>{{ $order->order_number }}</b> pada berita transfer.
        </div>
    @endunless
</div>
</body>
</html>
