<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('shop:id,user_id,name,status')
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->q . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when(in_array($request->role, ['admin', 'user'], true), fn ($q) => $q->where('role', $request->role))
            ->when(in_array($request->status, ['active', 'banned'], true), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.user.index', compact('users'));
    }

    public function edit($id)
    {
        return view('admin.user.edit', ['user' => User::findOrFail($id)]);
    }

    public function update_member(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'role'     => 'required|in:admin,user',
            'status'   => 'nullable|in:active,banned',
            'password' => 'nullable|min:6',
            'phone'    => 'nullable|string|max:20',
            'address'  => 'nullable|string|max:500',
        ], [], [
            'name' => 'họ tên', 'role' => 'vai trò', 'status' => 'trạng thái', 'password' => 'mật khẩu',
            'phone' => 'số điện thoại', 'address' => 'địa chỉ',
        ]);

        // tự hạ quyền / tự khóa = tự đá mình ra khỏi admin
        if ($user->id == auth()->id() && ($request->role !== 'admin' || $request->status === 'banned')) {
            return back()->withInput()->with('error', 'Không thể tự hạ quyền hoặc tự khóa tài khoản của chính bạn.');
        }

        $data = $request->only('name', 'email', 'role', 'phone', 'address');

        if ($request->filled('status')) {
            $data['status'] = $request->status;
        }

        if ($request->filled('password')) {
            $data['password'] = bcrypt($request->password);
        }

        $user->update($data);

        // khóa tài khoản → thu hồi mọi token đang đăng nhập ở React, có hiệu lực ngay
        if ($user->status === 'banned') {
            $user->tokens()->delete();
        }

        return redirect()->route('admin.user.index')->with('success', "Đã lưu thông tin \"{$user->name}\".");
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id == auth()->id()) {
            return back()->with('error', 'Không thể tự xóa tài khoản của chính bạn.');
        }

        if ($user->role === 'admin') {
            return back()->with('error', 'Không thể xóa tài khoản quản trị khác.');
        }

        $user->delete();

        return redirect()->route('admin.user.index')->with('success', "Đã xóa người dùng \"{$user->name}\".");
    }

    public function profile()
    {
        return view('admin.user.profile', [
            'user'      => Auth::user(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = Auth::user();

        $data = [
            'name'       => $request->name,
            'phone'      => $request->phone,
            'address'    => $request->address,
            'id_country' => $request->id_country,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            $fileName = time() . '_' . $request->avatar->getClientOriginalName();
            $request->avatar->move(public_path('uploads/avatars'), $fileName);

            $data['avatar'] = 'uploads/avatars/' . $fileName;
        }

        $user->update($data);

        return redirect()->route('admin.profile')->with('success', 'Đã lưu hồ sơ.');
    }
}
