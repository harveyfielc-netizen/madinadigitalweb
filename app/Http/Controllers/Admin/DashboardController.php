<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;
class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'products'=>Product::count(), 'orders'=>Order::count(),
            'pending'=>Order::whereIn('status',['Menunggu konfirmasi','Menunggu pembayaran'])->count(),
            'revenue'=>Order::whereIn('payment_status',['paid','settlement','capture'])->whereIn('status',['Dikirim','Selesai'])->sum('grand_total'),
            'unread_contacts'=>ContactMessage::where('is_read', false)->count(),
        ];
        $recentOrders = Order::latest()->take(8)->get();
        return view('admin.dashboard', compact('stats','recentOrders'));
    }
}
