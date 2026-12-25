<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShopResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class MemberController extends Controller
{
    public $successStatus = 200;

    // tài khoản đang đăng nhập + gian hàng (nếu có) — SPA dùng để biết có phải người bán
    public function me()
    {
        $user = auth()->user();

        return response()->json([
            'response' => 'success',
            'data'     => new UserResource($user),
            'shop'     => $user->shop ? new ShopResource($user->shop) : null,
        ], $this->successStatus);
    }

    // $id trong URL BỊ BỎ QUA — chỉ sửa được chính tài khoản đang đăng nhập (chống IDOR).
    public function updateProfile(Request $request, $id = null)
    {
        $user = auth()->user();

        // whitelist field — KHÔNG cho set role/status/level qua đây (chống leo quyền)
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email,' . $user->id,
            'phone'    => 'nullable|string|max:20',
            'address'  => 'nullable|string|max:500',
            'password' => 'nullable|string|min:6',
            'avatar'   => 'nullable|string|max:7000000', // base64 của ảnh ~5 MB
        ]);

        // avatar mới (base64) → kiểm + resize + lưu; không có thì giữ nguyên
        if (!empty($data['avatar'])) {
            $data['avatar'] = $this->storeAvatar($data['avatar'], $user->avatar);
        } else {
            unset($data['avatar']); // giữ avatar cũ
        }

        // password: có thì hash, không thì giữ nguyên
        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        // token trả lại để giữ tương thích frontend (UpdateUser.js cần res.data.token).
        // ponytail: nên bỏ khi dọn frontend — tạo token mỗi lần sửa profile là thừa.
        $token = $user->createToken('authToken')->plainTextToken;

        return response()->json([
            'response' => 'success',
            'token' => $token,
            'Auth' => $user->only(['id', 'name', 'email', 'phone', 'address', 'avatar']),
        ], $this->successStatus);
    }

    /**
     * Lưu avatar từ data URL. Đuôi file lấy từ NỘI DUNG ảnh, không từ dữ liệu client khai
     * (khai "image/php" mà tin theo là ghi được file .php vào thư mục public).
     */
    private function storeAvatar(string $dataUrl, ?string $old): string
    {
        $binary = base64_decode(substr($dataUrl, (int) strpos($dataUrl, ',') + 1), true);
        $info = $binary ? @getimagesizefromstring($binary) : false;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;

        // chặn kích thước điểm ảnh: file nhỏ vẫn có thể bung ra ngốn hết RAM
        if (!$ext || $info[0] * $info[1] > 25_000_000) {
            $this->invalidAvatar();
        }

        $dir = public_path('uploads/avatars');
        File::ensureDirectoryExists($dir);
        $name = Str::uuid() . '.' . $ext;

        try {
            // vẽ lại ảnh → mọi dữ liệu nhét kèm trong file gốc bị bỏ
            (new ImageManager(new Driver()))->read($binary)->resize(200, 200)->save("$dir/$name");
        } catch (\Intervention\Image\Exceptions\RuntimeException) {
            $this->invalidAvatar(); // header đúng nhưng dữ liệu ảnh hỏng
        }

        if ($old) {
            File::delete($dir . '/' . basename($old)); // chỉ xóa ảnh cũ khi ảnh mới đã lưu xong
        }

        return $name;
    }

    private function invalidAvatar(): never
    {
        throw ValidationException::withMessages(['avatar' => 'Ảnh đại diện phải là JPG, PNG hoặc WebP hợp lệ.']);
    }
}
