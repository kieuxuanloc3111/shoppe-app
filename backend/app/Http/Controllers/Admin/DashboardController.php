<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Products;
use App\Models\Shop;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard.dashboard', [
            'counts' => [
                'users'          => User::count(),
                'users_banned'   => User::where('status', 'banned')->count(),
                'shops'          => Shop::count(),
                'shops_pending'  => Shop::where('status', 'pending')->count(),
                'products'       => Products::count(),
                'products_hidden'=> Products::where('is_active', false)->count(),
                'orders'         => Order::count(),
                'orders_unpaid'  => Order::where('payment_status', 'pending')->count(),
            ],
            'recentOrders' => Order::with(['buyer:id,name', 'shopOrders:id,order_id,status'])
                ->latest('id')->take(8)->get(),
            'pendingShops' => Shop::with('user:id,name,email')
                ->where('status', 'pending')->oldest('id')->take(8)->get(),
        ]);
    }
}
