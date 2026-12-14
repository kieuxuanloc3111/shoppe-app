@extends('admin.layouts.app')

@section('title', 'Gian hàng')

@section('content')
<div class="page-head">
    <div>
        <h1>Gian hàng</h1>
        <p class="sub">Duyệt gian hàng mới và tạm khóa gian hàng vi phạm.</p>
    </div>
</div>

<section class="panel">
    <nav class="tabs" aria-label="Lọc theo trạng thái">
        @foreach ([null => 'Tất cả', 'pending' => 'Chờ duyệt', 'active' => 'Đang hoạt động', 'suspended' => 'Tạm khóa'] as $key => $label)
            <a href="{{ route('admin.shop.index', array_filter(['status' => $key, 'q' => request('q')])) }}"
               @if (($status ?? '') === ($key ?: '')) aria-current="page" @endif>
                {{ $label }}<span class="n">{{ $key ? ($tabCounts[$key] ?? 0) : $tabCounts->sum() }}</span>
            </a>
        @endforeach
    </nav>

    <form class="filters" method="GET" action="{{ route('admin.shop.index') }}" role="search">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        <div class="field grow">
            <label for="q" class="label">Tìm gian hàng</label>
            <input id="q" name="q" class="input" value="{{ request('q') }}" placeholder="Tên gian hàng, tên hoặc email chủ shop">
        </div>
        <button class="btn">Tìm</button>
        @if (request('q'))<a class="btn" href="{{ route('admin.shop.index', array_filter(['status' => $status])) }}">Xóa tìm kiếm</a>@endif
    </form>

    @if ($shops->isEmpty())
        <div class="empty">
            @if (request('q') || $status)
                <strong>Không có gian hàng nào khớp</strong>
                <p>Thử từ khóa khác hoặc chuyển sang thẻ "Tất cả".</p>
            @else
                <strong>Chưa có gian hàng nào</strong>
                <p>Người dùng mở gian hàng từ ứng dụng mua sắm. Gian hàng mới sẽ hiện ở đây để bạn duyệt.</p>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Gian hàng</th>
                    <th>Chủ shop</th>
                    <th class="num">Sản phẩm</th>
                    <th>Ngày mở</th>
                    <th>Trạng thái</th>
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($shops as $shop)
                    <tr>
                        <td>
                            <span class="title">{{ $shop->name }}</span>
                            <span class="meta">{{ $shop->slug }}</span>
                        </td>
                        <td>
                            @if ($shop->user)
                                <a href="{{ route('admin.user.edit', $shop->user->id) }}">{{ $shop->user->name }}</a>
                                <span class="meta">{{ $shop->user->email }}</span>
                            @else
                                <span class="muted">Không rõ</span>
                            @endif
                        </td>
                        <td class="num">
                            <a href="{{ route('admin.product.index', ['shop_id' => $shop->id]) }}">{{ number_format($shop->products_count, 0, ',', '.') }}</a>
                        </td>
                        <td class="nowrap">{{ $shop->created_at?->format('d/m/Y') }}</td>
                        <td>@include('admin.partials.status', ['s' => $shop->status, 'kind' => 'shop'])</td>
                        <td>
                            <div class="row-actions">
                                @if ($shop->status !== 'active')
                                    <form method="POST" action="{{ route('admin.shop.approve', $shop->id) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-primary">{{ $shop->status === 'pending' ? 'Duyệt gian hàng' : 'Mở lại' }}</button>
                                    </form>
                                @endif
                                @if ($shop->status !== 'suspended')
                                    <form method="POST" action="{{ route('admin.shop.suspend', $shop->id) }}"
                                          data-confirm="Gian hàng &quot;{{ $shop->name }}&quot; sẽ chuyển sang tạm khóa. Bạn có thể mở lại sau."
                                          data-confirm-label="Tạm khóa">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-danger">{{ $shop->status === 'pending' ? 'Từ chối' : 'Tạm khóa' }}</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $shops])
    @endif
</section>
@endsection
