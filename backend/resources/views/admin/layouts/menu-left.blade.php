<aside class="left-sidebar" data-sidebarbg="skin5">
    <div class="scroll-sidebar">
        <nav class="sidebar-nav">
            <ul id="sidebarnav">
                @foreach ([
                    ['admin.dashboard',      'mdi-av-timer',          'Dashboard'],
                    ['admin.profile',        'mdi-account-network',   'Profile'],
                    ['admin.country.index',  'mdi-border-none',       'Country'],
                    ['admin.category.index', 'mdi-view-list',         'Category'],
                    ['admin.brand.index',    'mdi-tag',               'Brand'],
                    ['admin.blog.index',     'mdi-blogger',           'Blog'],
                    ['admin.user.index',     'mdi-account-multiple',  'User List'],
                    ['admin.product.index',  'mdi-cart',              'Product List'],
                ] as [$route, $icon, $label])
                    <li class="sidebar-item">
                        <a class="sidebar-link waves-effect waves-dark" href="{{ route($route) }}">
                            <i class="mdi {{ $icon }}"></i>
                            <span class="hide-menu">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </div>
</aside>
