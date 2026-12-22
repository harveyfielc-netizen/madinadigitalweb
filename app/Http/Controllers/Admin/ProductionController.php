<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\View\View;
class ProductionController extends Controller
{
    public function index(): View
    {
        $orders = Order::with(['items','files'])->whereIn('status',['Diproses','Dalam produksi','Siap diambil/dikirim'])->latest()->paginate(20);
        $statuses = auth()->user()->hasRole('production') ? ['Dalam produksi','Siap diambil/dikirim','Dikirim','Selesai'] : OrderController::STATUSES;
        return view('admin.production.index', compact('orders','statuses'));
    }
}
