<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function index(): View
    {
        return view('pages.tracking', ['order' => null]);
    }

    public function show(Request $request): View
    {
        $data = $request->validate(['kode' => ['required', 'string', 'max:80']]);
        $order = Order::with('items')->where('order_number', $data['kode'])->first();

        return view('pages.tracking', compact('order'));
    }
}
