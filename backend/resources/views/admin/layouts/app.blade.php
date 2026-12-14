<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quản trị') | Shoppe Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Bricolage+Grotesque:opsz,wdth,wght@12..96,75..100,400..800&display=swap&subset=vietnamese" rel="stylesheet">
    <link href="{{ asset('admin/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    // ponytail: 1 count query per admin page; move to a view composer if it ever shows up in profiling
    $pendingShops = \App\Models\Shop::where('status', 'pending')->count();
    $nav = [
        null => [['admin.dashboard', 'admin.dashboard', 'Tổng quan']],
        'Vận hành' => [
            ['admin.order.index', 'admin.order.*', 'Đơn hàng'],
            ['admin.shop.index', 'admin.shop.*', 'Gian hàng'],
            ['admin.product.index', 'admin.product.*', 'Sản phẩm'],
            ['admin.user.index', 'admin.user.*', 'Người dùng'],
        ],
        'Danh mục' => [
            ['admin.category.index', 'admin.category.*', 'Ngành hàng'],
            ['admin.brand.index', 'admin.brand.*', 'Thương hiệu'],
            ['admin.country.index', 'admin.country.*', 'Quốc gia'],
        ],
        'Nội dung' => [
            ['admin.blog.index', 'admin.blog.*', 'Bài viết'],
        ],
    ];
@endphp
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="wordmark" href="{{ route('admin.dashboard') }}" aria-label="Shoppe Admin, về tổng quan">
            @include('admin.partials.mark')
            <span>Shoppe<small>Admin</small></span>
        </a>
        <nav class="nav" aria-label="Điều hướng chính">
            @foreach ($nav as $group => $items)
                <div class="nav-group">
                    @if ($group)<p>{{ $group }}</p>@endif
                    @foreach ($items as [$route, $pattern, $label])
                        <a href="{{ route($route) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
                            {{ $label }}
                            @if ($route === 'admin.shop.index' && $pendingShops)
                                <span class="nav-count" title="{{ $pendingShops }} gian hàng chờ duyệt">{{ $pendingShops }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" class="btn btn-sm menu-toggle" aria-controls="sidebar" aria-expanded="false" id="menu-toggle">
                <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4h12M2 8h12M2 12h12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                Menu
            </button>
            <div class="who">
                <span class="name">Xin chào, <strong>{{ auth()->user()->name }}</strong></span>
                <a href="{{ route('admin.profile') }}">Hồ sơ</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm">Đăng xuất</button>
                </form>
            </div>
        </header>

        <main class="content" id="content">
            @if (session('success'))
                <div class="flash ok" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash bad" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash bad" role="alert">
                    <div>
                        <strong>Chưa lưu được, kiểm tra lại:</strong>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="footer">kieuxuanloc 2026</footer>
    </div>
</div>

<dialog class="confirm" id="confirm-dialog" aria-labelledby="confirm-title">
    <form method="dialog">
        <h2 id="confirm-title">Bạn chắc chứ?</h2>
        <p id="confirm-text"></p>
        <div class="form-actions">
            <button value="cancel" class="btn">Hủy</button>
            <button value="ok" class="btn btn-solid-danger" id="confirm-ok">Xác nhận</button>
        </div>
    </form>
</dialog>

<script>
// Mobile sidebar toggle
(function () {
    var btn = document.getElementById('menu-toggle');
    btn.addEventListener('click', function () {
        var open = document.body.classList.toggle('nav-open');
        btn.setAttribute('aria-expanded', open);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('nav-open')) btn.click();
    });
})();

// Forms with data-confirm="..." ask before submitting (destructive actions)
(function () {
    var dlg = document.getElementById('confirm-dialog');
    document.addEventListener('submit', function (e) {
        var form = e.target, msg = form.dataset.confirm;
        if (!msg || form.dataset.confirmed) return;
        e.preventDefault();
        if (!dlg.showModal) { if (confirm(msg)) { form.dataset.confirmed = 1; form.submit(); } return; }
        document.getElementById('confirm-text').textContent = msg;
        document.getElementById('confirm-ok').textContent = form.dataset.confirmLabel || 'Xác nhận';
        dlg.returnValue = '';
        dlg.onclose = function () {
            if (dlg.returnValue === 'ok') { form.dataset.confirmed = 1; form.submit(); }
        };
        dlg.showModal();
    });
})();
</script>
@stack('scripts')
</body>
</html>
