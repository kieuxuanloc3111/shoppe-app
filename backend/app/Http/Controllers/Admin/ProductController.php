<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Products;
use App\Models\Shop;
use Illuminate\Http\Request;

// Admin chỉ xem / ẩn / xóa mềm. Giá, tồn kho, ảnh do seller quản lý qua API.
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Products::with(['shop:id,name', 'category:id,name', 'images', 'variants:id,product_id,price,stock'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($request->filled('shop_id'), fn ($q) => $q->where('shop_id', $request->shop_id))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when(in_array($request->active, ['0', '1'], true), fn ($q) => $q->where('is_active', $request->active === '1'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.product.index', [
            'products'   => $products,
            // ponytail: full dropdowns; switch to a search box when shops reach the thousands
            'shops'      => Shop::orderBy('name')->get(['id', 'name']),
            'categories' => CategoryController::flatTree(),
        ]);
    }

    public function show($id)
    {
        $product = Products::with(['shop.user:id,name,email', 'category', 'brand', 'images', 'variants', 'options'])
            ->findOrFail($id);

        return view('admin.product.show', compact('product'));
    }

    public function toggle($id)
    {
        $product = Products::findOrFail($id);
        $product->update(['is_active' => !$product->is_active]);

        return back()->with('success', $product->is_active
            ? "Đã hiện lại sản phẩm \"{$product->name}\"."
            : "Đã ẩn sản phẩm \"{$product->name}\" khỏi cửa hàng.");
    }

    public function destroy($id)
    {
        $product = Products::findOrFail($id);
        $product->delete(); // soft delete: đơn cũ vẫn giữ tham chiếu

        return redirect()->route('admin.product.index')
            ->with('success', "Đã xóa sản phẩm \"{$product->name}\".");
    }
}
