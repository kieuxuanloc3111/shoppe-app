<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập | Shoppe Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&display=swap&subset=vietnamese" rel="stylesheet">
    <link href="{{ asset('admin/admin.css') }}" rel="stylesheet">
</head>
<body>
<div class="login">
    <section class="login-brand">
        <div class="wordmark">
            @include('admin.partials.mark')
            <span>Shoppe<small>Admin</small></span>
        </div>
        <p>Duyệt gian hàng, theo dõi đơn hàng và giữ cho sàn vận hành trơn tru.</p>
    </section>

    <main class="login-form">
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <h1>Đăng nhập</h1>
            <p class="sub">Chỉ tài khoản quản trị mới vào được trang này.</p>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" class="input" value="{{ old('email') }}"
                       required autocomplete="email" autofocus
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="error" id="email-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" class="input" required autocomplete="current-password"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password')<p class="error" id="password-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label class="check"><input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}> Ghi nhớ đăng nhập</label>
            </div>

            <button type="submit" class="btn btn-primary">Đăng nhập</button>
            <p class="footer">kieuxuanloc 2026</p>
        </form>
    </main>
</div>
</body>
</html>
