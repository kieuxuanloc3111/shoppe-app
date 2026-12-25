<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Auth\Notifications\ResetPassword;
use Laravel\Sanctum\Sanctum;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        Paginator::useBootstrap();

        // Token của tài khoản bị khóa không dùng được nữa (mọi API cần đăng nhập → 401, React tự đăng xuất).
        // Khóa user cũng xóa token (Admin\UserController), đây là lớp chặn thứ hai cho chắc.
        Sanctum::authenticateAccessTokensUsing(
            fn ($token, bool $isValid) => $isValid && $token->tokenable?->status !== 'banned'
        );

        // reset link points to React SPA, not blade route
        ResetPassword::createUrlUsing(function ($user, string $token) {
            $frontend = env('FRONTEND_URL', 'http://localhost:3000');
            return "{$frontend}/reset-password?token={$token}&email=" . urlencode($user->getEmailForPasswordReset());
        });
    }
}
