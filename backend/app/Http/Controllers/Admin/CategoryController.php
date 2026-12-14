<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Products;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CategoryController extends Controller
{
    /**
     * Cây danh mục dàn phẳng theo thứ tự hiển thị, mỗi node có ->depth.
     * $excludeId: bỏ node đó + toàn bộ con cháu (dùng cho chọn danh mục cha, tránh vòng lặp).
     */
    public static function flatTree(?int $excludeId = null): Collection
    {
        $byParent = Category::orderBy('name')->get()->groupBy(fn ($c) => $c->parent_id ?? 0);
        $out = collect();

        $walk = function ($parentId, $depth) use (&$walk, $byParent, $out, $excludeId) {
            foreach ($byParent[$parentId] ?? [] as $c) {
                if ($c->id === $excludeId) continue;
                $c->depth = $depth;
                $out->push($c);
                $walk($c->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $out;
    }

    public function index()
    {
        return view('admin.category.index', [
            'categories'    => self::flatTree(),
            'productCounts' => Products::withTrashed()->selectRaw('category_id, count(*) as n')
                ->groupBy('category_id')->pluck('n', 'category_id'),
        ]);
    }

    public function create()
    {
        return view('admin.category.form', ['category' => null, 'parents' => self::flatTree()]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request));

        return redirect()->route('admin.category.index')->with('success', 'Đã thêm danh mục.');
    }

    public function edit($id)
    {
        $category = Category::findOrFail($id);

        return view('admin.category.form', ['category' => $category, 'parents' => self::flatTree($category->id)]);
    }

    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        $data = $this->validated($request);

        // không cho chọn chính nó / con cháu của nó làm cha (tạo vòng lặp cây)
        if ($data['parent_id'] && !self::flatTree($category->id)->contains('id', (int) $data['parent_id'])) {
            return back()->withInput()->withErrors(['parent_id' => 'Không thể chọn chính danh mục này hoặc danh mục con của nó làm danh mục cha.']);
        }

        $category->update($data);

        return redirect()->route('admin.category.index')->with('success', 'Đã lưu danh mục.');
    }

    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        // products.category_id cascade → xóa danh mục sẽ xóa cứng sản phẩm của seller. Chặn.
        $n = Products::withTrashed()->where('category_id', $category->id)->count();
        if ($n > 0) {
            return back()->with('error', "Không xóa được \"{$category->name}\": còn {$n} sản phẩm thuộc danh mục này. Chuyển sản phẩm sang danh mục khác trước.");
        }

        $category->delete(); // danh mục con trở thành danh mục gốc (nullOnDelete)

        return redirect()->route('admin.category.index')->with('success', "Đã xóa danh mục \"{$category->name}\".");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'parent_id'       => 'nullable|exists:categories,id',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
        ], [], [
            'name' => 'tên danh mục', 'parent_id' => 'danh mục cha', 'commission_rate' => 'hoa hồng',
        ]);
        $data['parent_id'] = $data['parent_id'] ?? null;
        $data['commission_rate'] = $data['commission_rate'] ?? 0;

        return $data;
    }
}
