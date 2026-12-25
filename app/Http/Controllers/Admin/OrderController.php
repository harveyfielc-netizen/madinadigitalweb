<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public const STATUSES = ['Menunggu konfirmasi', 'Menunggu pembayaran', 'Diproses', 'Dalam produksi', 'Siap diambil/dikirim', 'Dikirim', 'Selesai', 'Dibatalkan'];

    public function index(): View
    {
        $orders = Order::with(['items', 'files'])->latest()->paginate(15);
        $statuses = self::STATUSES;

        return view('admin.orders.index', compact('orders', 'statuses'));
    }

    public function invoice(Order $order): View
    {
        $order->load('items');
        $backUrl = route('admin.orders.index');

        return view('orders.invoice', compact('order', 'backUrl'));
    }

    public function updateStatus(Request $request, Order $order, OrderNotificationService $notifier): RedirectResponse
    {
        $allowed = $request->user()->hasRole('production') ? ['Dalam produksi', 'Siap diambil/dikirim', 'Dikirim', 'Selesai'] : self::STATUSES;
        $data = $request->validate(['status' => ['required', 'in:' . implode(',', $allowed)]]);

        if (in_array($data['status'], ['Diproses', 'Dalam produksi', 'Siap diambil/dikirim', 'Dikirim', 'Selesai'], true)
            && !in_array($order->payment_status, ['paid', 'settlement', 'capture'], true)
            && !$request->user()->hasRole('owner')) {
            return back()->with('error', 'Pesanan belum dibayar dan belum dapat diproses operator.');
        }

        if ($order->status === $data['status']) {
            return back()->with('success', 'Status pesanan tidak berubah.');
        }

        $order->update(['status' => $data['status']]);

        $intro = "Status pesanan Anda telah diperbarui menjadi: {$data['status']}.";
        if ($order->tracking_number && in_array($data['status'], ['Dikirim', 'Selesai'], true)) {
            $intro .= " Nomor resi pengiriman: {$order->tracking_number}.";
        }
        $notifier->send($order, "Status Pesanan: {$data['status']}", $intro);

        return back()->with('success', 'Status pesanan diperbarui.');
    }

    public function updateTotals(Request $request, Order $order, OrderNotificationService $notifier): RedirectResponse
    {
        abort_if(in_array($order->payment_status, ['paid', 'settlement', 'capture'], true), 422, 'Total tidak dapat diubah setelah pembayaran diterima.');
        $data = $request->validate([
            'shipping_cost' => ['required', 'integer', 'min:0', 'max:100000000'],
            'grand_total' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);

        $order->update([
            'shipping_cost' => $data['shipping_cost'],
            'grand_total' => $data['grand_total'],
            'status' => 'Menunggu pembayaran',
            'payment_status' => 'unpaid',
            'snap_token' => null,
            'snap_redirect_url' => null,
        ]);

        $notifier->send($order, 'Tagihan Siap Dibayar', 'Admin telah mengonfirmasi total akhir pesanan dan ongkos kirim Anda. Silakan selesaikan pembayaran dalam 1×24 jam agar pesanan segera diproduksi.');

        return back()->with('success', 'Total akhir pesanan disimpan. Pelanggan sekarang dapat melakukan pembayaran.');
    }

    public function verifyPayment(Request $request, Order $order, OrderNotificationService $notifier): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        if ($data['decision'] === 'approve') {
            abort_unless($order->payment_proof_path, 422, 'Bukti transfer belum diunggah.');
            $order->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
                'payment_verified_by' => $request->user()->id,
                'status' => 'Diproses',
            ]);
            $notifier->send($order, 'Pembayaran Diverifikasi', 'Bukti transfer Anda telah disetujui tim Finance. Pesanan Anda sekarang masuk tahap proses cetak.');

            return back()->with('success', 'Pembayaran berhasil diverifikasi. Pesanan masuk proses.');
        }

        $order->update(['payment_status' => 'rejected']);
        $notifier->send($order, 'Bukti Transfer Ditolak', 'Bukti transfer yang Anda unggah belum dapat diverifikasi. Silakan periksa kembali dan unggah ulang bukti transfer yang valid.');

        return back()->with('success', 'Bukti transfer ditolak. Pelanggan dapat mengunggah ulang bukti.');
    }

    public function updateCosts(Request $request, OrderItem $item): RedirectResponse
    {
        $data = $request->validate(['material_cost' => ['required', 'integer', 'min:0'], 'toner_cost' => ['required', 'integer', 'min:0']]);
        $item->update($data);

        return back()->with('success', 'Biaya produksi berhasil disimpan.');
    }

    public function updateTracking(Request $request, Order $order, OrderNotificationService $notifier): RedirectResponse
    {
        $data = $request->validate([
            'shipping_courier' => ['nullable', 'string', 'max:80'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
        ]);
        $trackingChanged = $order->shipping_courier !== ($data['shipping_courier'] ?? null)
            || $order->tracking_number !== ($data['tracking_number'] ?? null);
        $order->update($data);

        if ($trackingChanged && ($order->shipping_courier || $order->tracking_number)) {
            $notifier->send(
                $order,
                'Informasi Pengiriman Diperbarui',
                'Informasi kurir atau nomor resi pesanan Anda telah diperbarui.'
            );
        }

        return back()->with('success', 'Kurir dan nomor resi berhasil diperbarui.');
    }
}
