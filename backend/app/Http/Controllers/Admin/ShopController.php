<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public const STATUSES = ['pending', 'active', 'suspended'];

    public function index(Request $request)
    {
        $status = in_array($request->status, self::STATUSES, true) ? $request->status : null;

        $shops = Shop::with('user:id,name,email')
            ->withCount('products')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $term)->orWhere('name', 'like', $term)));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $tabCounts = Shop::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.shop.index', compact('shops', 'status', 'tabCounts'));
    }

    // pending|suspended → active
    public function approve($id)
    {
        $shop = Shop::findOrFail($id);

        if ($shop->status === 'active') {
            return back()->with('error', "Gian hàng \"{$shop->name}\" đang hoạt động rồi.");
        }

        $wasPending = $shop->status === 'pending';
        $shop->update(['status' => 'active']);

        return back()->with('success', $wasPending
            ? "Đã duyệt gian hàng \"{$shop->name}\"."
            : "Đã mở lại gian hàng \"{$shop->name}\".");
    }

    // pending|active → suspended
    public function suspend($id)
    {
        $shop = Shop::findOrFail($id);

        if ($shop->status === 'suspended') {
            return back()->with('error', "Gian hàng \"{$shop->name}\" đã bị tạm khóa trước đó.");
        }

        $shop->update(['status' => 'suspended']);

        return back()->with('success', "Đã tạm khóa gian hàng \"{$shop->name}\".");
    }
}
