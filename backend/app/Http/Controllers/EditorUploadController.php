<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Upload ảnh cho trình soạn thảo (Quill) + ảnh bìa blog. Dùng chung admin (web) và seller (API).
 * Tên file = uuid + đuôi đoán từ nội dung (không tin tên/đuôi client gửi).
 * Lưu public/uploads/editor/YYYY/MM (đã gitignore).
 */
class EditorUploadController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'image' => 'required|file|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
        ], [], ['image' => 'ảnh']);

        $file = $request->file('image');
        $dir  = 'uploads/editor/' . date('Y/m');
        $name = Str::uuid() . '.' . $file->guessExtension();
        $file->move(public_path($dir), $name);

        $path = "$dir/$name";

        return response()->json(['path' => $path, 'url' => asset($path)], 201);
    }
}
