<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Products;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function index()
    {
        return view('admin.brand.index', [
            'brands'        => Brand::orderBy('name')->get(),
            'productCounts' => Products::withTrashed()->selectRaw('brand_id, count(*) as n')
                ->groupBy('brand_id')->pluck('n', 'brand_id'),
        ]);
    }

    public function create()
    {
        return view('admin.brand.form', ['brand' => null]);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255'], [], ['name' => 'tên thương hiệu']);
        Brand::create(['name' => $request->name]);

        return redirect()->route('admin.brand.index')->with('success', 'Đã thêm thương hiệu.');
    }

    public function edit($id)
    {
        return view('admin.brand.form', ['brand' => Brand::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:255'], [], ['name' => 'tên thương hiệu']);
        Brand::findOrFail($id)->update(['name' => $request->name]);

        return redirect()->route('admin.brand.index')->with('success', 'Đã lưu thương hiệu.');
    }

    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);

        // products.brand_id cascade → chặn để không xóa cứng sản phẩm của seller
        $n = Products::withTrashed()->where('brand_id', $brand->id)->count();
        if ($n > 0) {
            return back()->with('error', "Không xóa được \"{$brand->name}\": còn {$n} sản phẩm dùng thương hiệu này.");
        }

        $brand->delete();

        return redirect()->route('admin.brand.index')->with('success', "Đã xóa thương hiệu \"{$brand->name}\".");
    }
}
