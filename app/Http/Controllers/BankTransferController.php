<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BankTransferController extends Controller
{
    public function submitProof(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless($order->status === 'Menunggu pembayaran', 403, 'Pesanan belum siap dibayar.');
        abort_unless($order->grand_total > 0, 422, 'Total pembayaran belum dikonfirmasi admin.');
        abort_unless(!in_array($order->payment_status, ['paid'], true), 422, 'Pembayaran sudah dikonfirmasi.');

        $data = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        if ($order->payment_proof_path) {
            Storage::disk('local')->delete($order->payment_proof_path);
        }
        $path = $request->file('payment_proof')->store('payment-proofs/'.$order->order_number, 'local');
        $order->update([
            'payment_proof_path' => $path,
            'payment_reference' => $data['payment_reference'] ?? null,
            'payment_submitted_at' => now(),
            'payment_status' => 'pending_review',
        ]);

        return back()->with('success', 'Bukti transfer berhasil dikirim dan menunggu verifikasi Finance.');
    }

    public function downloadProof(Order $order): StreamedResponse
    {
        abort_unless($order->payment_proof_path && Storage::disk('local')->exists($order->payment_proof_path), 404);
        return Storage::disk('local')->download($order->payment_proof_path, 'bukti-'.$order->order_number);
    }
}
