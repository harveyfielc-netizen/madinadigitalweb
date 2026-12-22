<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransController extends Controller
{
    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if (in_array($order->payment_status, ['paid', 'settlement', 'capture'], true)) {
            return back()->with('success', 'Pesanan ini sudah dibayar.');
        }
        abort_unless($order->status === 'Menunggu pembayaran', 403, 'Pembayaran baru dapat dilakukan setelah admin mengonfirmasi total pesanan.');
        abort_unless($order->grand_total > 0, 422, 'Total tagihan belum tersedia.');

        if (!$order->customer_email) {
            return back()->with('error', 'Tambahkan email pada data pesanan sebelum membayar.');
        }

        $serverKey = config('midtrans.server_key');
        if (!$serverKey) {
            return back()->with('error', 'Pembayaran online Midtrans belum dikonfigurasi (MIDTRANS_SERVER_KEY kosong di .env). Silakan gunakan Transfer Bank BCA atau hubungi admin.');
        }

        if ($order->snap_token && $order->snap_redirect_url && $order->payment_status === 'pending') {
            return redirect()->away($order->snap_redirect_url);
        }

        $order->loadMissing('items');
        $items = $order->items->map(fn ($i) => [
            'id' => (string) $i->id,
            'price' => (int) $i->subtotal,
            'quantity' => 1,
            'name' => mb_substr("{$i->product_name} (x{$i->quantity})", 0, 50),
        ]);

        if ($order->shipping_cost > 0) {
            $items->push([
                'id' => 'shipping',
                'price' => (int) $order->shipping_cost,
                'quantity' => 1,
                'name' => mb_substr('Ongkos kirim ' . ($order->shipping_courier ?: ''), 0, 50),
            ]);
        }

        $itemsSum = (int) $items->sum('price');
        $diff = (int) $order->grand_total - $itemsSum;
        if ($diff !== 0) {
            $items = collect([[
                'id' => 'order-' . $order->order_number,
                'price' => (int) $order->grand_total,
                'quantity' => 1,
                'name' => mb_substr('Pesanan ' . $order->order_number, 0, 50),
            ]]);
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->grand_total,
            ],
            'customer_details' => [
                'first_name' => $order->customer_name,
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ],
            'callbacks' => [
                'finish' => route('midtrans.finish', ['order' => $order->order_number]),
            ],
            'item_details' => $items->values()->all(),
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post(config('midtrans.snap_url'), $payload);

        if (!$response->successful() || !$response->json('token') || !$response->json('redirect_url')) {
            Log::error('Midtrans Snap token creation failed', [
                'order' => $order->order_number,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            return back()->with('error', 'Gagal membuat halaman pembayaran Midtrans. Silakan coba lagi atau gunakan Transfer BCA.');
        }

        $order->update([
            'snap_token' => $response->json('token'),
            'snap_redirect_url' => $response->json('redirect_url'),
            'payment_method' => 'midtrans',
            'payment_status' => 'pending',
            'status' => 'Menunggu pembayaran',
        ]);

        return redirect()->away($response->json('redirect_url'));
    }

    public function notification(Request $request, OrderNotificationService $notifier): JsonResponse
    {
        $data = $request->all();
        $order = Order::where('order_number', $data['order_id'] ?? '')->first();
        if (!$order) {
            return response()->json(['message' => 'order not found'], 404);
        }

        $secret = config('midtrans.signature_secret') ?: config('midtrans.server_key');
        if (!$secret) {
            return response()->json(['message' => 'signature secret not configured'], 503);
        }

        $expected = hash('sha512', ($data['order_id'] ?? '') . ($data['status_code'] ?? '') . ($data['gross_amount'] ?? '') . $secret);
        if (!isset($data['signature_key']) || !hash_equals($expected, (string) $data['signature_key'])) {
            Log::warning('Midtrans notification signature mismatch', ['order' => $order->order_number]);

            return response()->json(['message' => 'invalid signature'], 403);
        }

        $transactionStatus = (string) ($data['transaction_status'] ?? '');
        $fraudStatus = (string) ($data['fraud_status'] ?? '');
        $paymentStatus = match ($transactionStatus) {
            'capture' => ($fraudStatus === 'accept' || $fraudStatus === '') ? 'capture' : 'pending',
            'settlement' => 'settlement',
            'pending' => 'pending',
            'deny' => 'deny',
            'cancel' => 'cancel',
            'expire' => 'expire',
            'refund', 'partial_refund' => 'refund',
            default => 'pending',
        };

        $becamePaid = false;
        DB::transaction(function () use ($order, $data, $paymentStatus, &$becamePaid) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (in_array($locked->payment_status, ['paid', 'settlement', 'capture'], true) && !in_array($paymentStatus, ['refund'], true)) {
                return;
            }

            $updates = [
                'payment_status' => $paymentStatus,
                'payment_transaction_id' => $data['transaction_id'] ?? $locked->payment_transaction_id,
                'payment_type' => $data['payment_type'] ?? $locked->payment_type,
                'payment_payload' => $data,
            ];

            if (in_array($paymentStatus, ['settlement', 'capture'], true)) {
                $updates['paid_at'] = $locked->paid_at ?? now();
                $updates['status'] = 'Diproses';
                $becamePaid = true;
            } elseif (in_array($paymentStatus, ['deny', 'cancel', 'expire'], true)) {
                $updates['status'] = 'Menunggu pembayaran';
            }

            $locked->update($updates);
        });

        if ($becamePaid) {
            $order->refresh();
            $notifier->send($order, 'Pembayaran Diterima', 'Pembayaran online Anda telah berhasil diverifikasi dan pesanan langsung masuk antrean proses cetak.');
        }

        return response()->json(['message' => 'notification processed']);
    }

    public function finish(Request $request): RedirectResponse
    {
        $orderNumber = $request->query('order_id') ?? $request->query('order');
        if ($orderNumber) {
            $order = Order::where('order_number', $orderNumber)->where('user_id', $request->user()->id)->first();
            if ($order) {
                return redirect()->route('account.orders.show', ['order' => $order->order_number])
                    ->with('success', 'Terima kasih. Status pembayaran akan diperbarui otomatis setelah konfirmasi Midtrans diterima.');
            }
        }

        return redirect()->route('account.orders')
            ->with('success', 'Terima kasih. Status pembayaran akan diperbarui setelah notifikasi resmi Midtrans diterima.');
    }
}
