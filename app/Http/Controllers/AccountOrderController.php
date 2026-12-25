<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->paginate(10);

        return view('account.orders', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        // Pelanggan hanya boleh melihat pesanannya sendiri.
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load(['items', 'statusHistories']);

        return view('account.order-show', compact('order'));
    }

    public function invoice(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        $order->load('items');
        $backUrl = route('account.orders.show', ['order' => $order->order_number]);

        return view('orders.invoice', compact('order', 'backUrl'));
    }
}
