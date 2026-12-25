<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\LoginRequest;
use App\Http\Requests\Api\AuthRequest;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use App\Http\Resources\UserResource;
// use Intervention\Image\Facades\Image;
class AuthController extends Controller
{
    public $successStatus = 200;

    public function register(AuthRequest $request)
    {
        $data = $request->all();

        // KHÔNG nhận avatar ở đây: endpoint công khai, đổi avatar làm ở hồ sơ (đã đăng nhập + kiểm ảnh)
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'role' => 'user',
        ]);

        return response()->json([
            'message' => 'success',
            'Auth' => new UserResource($user)
        ]);
    }
    public function login(LoginRequest $request)
    {
        // API chỉ phát token, không dùng session → kiểm mật khẩu trực tiếp thay vì Auth::attempt
        $user = User::where('email', $request->email)->where('role', 'user')->first();

        if (!$user || !Hash::check((string) $request->password, $user->password)) {
            return response()->json([
                'response' => 'error',
                'errors'   => ['errors' => 'invalid email or password'],
            ], $this->successStatus);
        }

        // Tài khoản bị admin khóa → không cấp token (trước đây trạng thái 'banned' không được kiểm ở đâu cả).
        // Báo rõ chỉ khi mật khẩu đúng → không lộ thông tin cho người đoán mật khẩu.
        if ($user->status === 'banned') {
            return response()->json([
                'response' => 'error',
                'message'  => 'Tài khoản của bạn đã bị khóa. Liên hệ quản trị sàn để biết thêm.',
            ], 403);
        }

        $token = $user->createToken('authToken')->plainTextToken;

        return response()->json([
            'success' => 'success',
            'token'   => $token,
            'Auth'    => new UserResource($user)
        ], $this->successStatus);
    }

    // client-only reset (React). Admin (level=1) has no self-service reset.
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // only members get a link; admin emails are ignored silently
        $user = User::where('email', $request->email)->first();
        if ($user && $user->role === 'user') {
            Password::sendResetLink($request->only('email'));
        }

        // same response either way — no user/level enumeration
        return response()->json([
            'response' => 'success',
            'message'  => 'If that email is registered, a reset link has been sent.',
        ], $this->successStatus);
    }

    // ported from Frontend\ForgotPasswordController@updatePassword
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->password = Hash::make($password);
                $user->save();
            }
        );

        return response()->json([
            'response' => $status === Password::PASSWORD_RESET ? 'success' : 'error',
            'message'  => __($status),
        ], $this->successStatus);
    }
}