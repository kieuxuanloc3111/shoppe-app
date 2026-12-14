<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index()
    {
        return view('admin.blog.index', ['blogs' => Blog::latest('id')->get()]);
    }

    public function create()
    {
        return view('admin.blog.form', ['blog' => null]);
    }

    public function store(Request $request)
    {
        Blog::create($this->validated($request));

        return redirect()->route('admin.blog.index')->with('success', 'Đã đăng bài viết.');
    }

    public function edit($id)
    {
        return view('admin.blog.form', ['blog' => Blog::findOrFail($id)]);
    }

    public function update(Request $request, $id)
    {
        Blog::findOrFail($id)->update($this->validated($request));

        return redirect()->route('admin.blog.index')->with('success', 'Đã lưu bài viết.');
    }

    public function destroy($id)
    {
        Blog::findOrFail($id)->delete();

        return redirect()->route('admin.blog.index')->with('success', 'Đã xóa bài viết.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'       => 'required|string|max:255',
            'image'       => 'nullable|string|max:255',
            'description' => 'nullable|string',
        ], [], ['title' => 'tiêu đề', 'image' => 'ảnh', 'description' => 'nội dung']);
    }
}
