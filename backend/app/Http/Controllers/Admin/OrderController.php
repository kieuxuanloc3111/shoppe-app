<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

// Chỉ xem. Vòng đời đơn do buyer/seller điều khiển qua API.
class OrderController extends Controller
{
    public const STATUSES = ['pending', 'confirmed', 'shipping', 'delivered', 'completed', 'cancelled'];
    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    public function index(Request $request)
    {
        $orders = Order::with(['buyer:id,name,email', 'shopOrders:id,order_id,shop_id,status', 'shopOrders.shop:id,name'])
            ->when(in_array($request->payment_status, self::PAYMENT_STATUSES, true),
                fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when(in_array($request->status, self::STATUSES, true),
                fn ($q) => $q->whereHas('shopOrders', fn ($s) => $s->where('status', $request->status)))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = ltrim(trim($request->q), '#');
                $q->where(function ($w) use ($term) {
                    if (ctype_digit($term)) {
                        $w->where('id', (int) $term);
                    }
                    $w->orWhere('receiver_name', 'like', "%$term%")
                      ->orWhere('receiver_phone', 'like', "%$term%")
                      ->orWhereHas('buyer', fn ($b) => $b->where('email', 'like', "%$term%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.order.index', compact('orders'));
    }

    public function show($id)
    {
        $order = Order::with(['buyer', 'payments', 'shopOrders.shop', 'shopOrders.items', 'shopOrders.fee'])
            ->findOrFail($id);

        return view('admin.order.show', compact('order'));
    }
}
