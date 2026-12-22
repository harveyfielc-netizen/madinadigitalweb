<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['from'=>['nullable','date'],'to'=>['nullable','date','after_or_equal:from']]);
        $base = Order::query()->when($data['from']??null,fn($q,$v)=>$q->whereDate('created_at','>=',$v))->when($data['to']??null,fn($q,$v)=>$q->whereDate('created_at','<=',$v));
        $count=(clone $base)->count();
        $revenue=(clone $base)->whereIn('payment_status',['paid','settlement','capture'])->sum('grand_total');
        $completedRevenue=(clone $base)->whereIn('status',['Dikirim','Selesai'])->whereIn('payment_status',['paid','settlement','capture'])->sum('grand_total');
        $costs=(clone $base)->join('order_items','orders.id','=','order_items.order_id')->selectRaw('SUM(order_items.material_cost) as material, SUM(order_items.toner_cost) as toner')->first();
        return view('admin.reports.index',compact('count','revenue','completedRevenue','costs'));
    }
}
