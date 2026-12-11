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
        $stats = [
            'Users'    => User::count(),
            'Shops'    => Shop::count(),
            'Products' => Products::count(),
            'Orders'   => Order::count(),
        ];

        return view('admin.dashboard.dashboard', compact('stats'));
    }
}
