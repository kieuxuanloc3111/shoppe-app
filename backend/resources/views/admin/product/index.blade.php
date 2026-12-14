@extends('admin.layouts.app')

@section('title', 'Sản phẩm')

@section('content')
@php
    $money = fn ($v) => number_format((float) $v, 0, ',', '.') . ' ₫';
    $filtered = request()->hasAny(['q', 'shop_id', 'category_id', 'active']) && collect(request()->only('q', 'shop_id', 'category_id', 'active'))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
@endphp

<div class="page-head">
    <div>
        <h1>Sản phẩm</h1>
        <p class="sub">Người bán tự quản lý giá và tồn kho. Ở đây bạn xem, ẩn hoặc xóa sản phẩm vi phạm.</p>
    </div>
</div>

<section class="panel">
    <form class="filters" method="GET" action="{{ route('admin.product.index') }}" role="search">
        <div class="field grow">
            <label for="q" class="label">Tìm sản phẩm</label>
            <input id="q" name="q" class="input" value="{{ request('q') }}" placeholder="Tên hoặc slug">
        </div>
        <div class="field">
            <label for="shop_id" class="label">Gian hàng</label>
            <select id="shop_id" name="shop_id" class="input">
                <option value="">Tất cả gian hàng</option>
                @foreach ($shops as $shop)
                    <option value="{{ $shop->id }}" @selected(request('shop_id') == $shop->id)>{{ $shop->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="category_id" class="label">Danh mục</label>
            <select id="category_id" name="category_id" class="input">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ str_repeat('— ', $c->depth) }}{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="active" class="label">Hiển thị</label>
            <select id="active" name="active" class="input">
                <option value="">Tất cả</option>
                <option value="1" @selected(request('active') === '1')>Đang bán</option>
                <option value="0" @selected(request('active') === '0')>Đang ẩn</option>
            </select>
        </div>
        <button class="btn">Lọc</button>
        @if ($filtered)<a class="btn" href="{{ route('admin.product.index') }}">Xóa lọc</a>@endif
    </form>

    @if ($products->isEmpty())
        <div class="empty">
            @if ($filtered)
                <strong>Không có sản phẩm nào khớp bộ lọc</strong>
                <p>Bỏ bớt điều kiện lọc hoặc <a href="{{ route('admin.product.index') }}">xem tất cả sản phẩm</a>.</p>
            @else
                <strong>Chưa có sản phẩm nào</strong>
                <p>Sản phẩm do người bán đăng từ gian hàng của họ. Hãy duyệt các gian hàng đang chờ để họ bắt đầu bán.</p>
                <a class="btn" href="{{ route('admin.shop.index', ['status' => 'pending']) }}">Xem gian hàng chờ duyệt</a>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Gian hàng</th>
                    <th>Danh mục</th>
                    <th class="num">Giá</th>
                    <th class="num">Tồn kho</th>
                    <th class="num">Đã bán</th>
                    <th>Hiển thị</th>
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($products as $p)
                    @php $img = $p->images->first(); @endphp
                    <tr>
                        <td>
                            <div class="cell-media">
                                @if ($img)
                                    <img class="thumb" src="{{ str_starts_with($img->url, 'http') ? $img->url : asset('upload/product/' . $img->url) }}" alt="" loading="lazy">
                                @else
                                    <span class="thumb" aria-hidden="true"></span>
                                @endif
                                <div>
                                    <a class="title" href="{{ route('admin.product.show', $p->id) }}">{{ $p->name }}</a>
                                    <span class="meta">#{{ $p->id }}, {{ $p->variants->count() }} phân loại</span>
                                </div>
                            </div>
                        </td>
                        <td>{{ $p->shop->name ?? 'Không rõ' }}</td>
                        <td>{{ $p->category->name ?? 'Không rõ' }}</td>
                        <td class="money">
                            @if ($p->variants->isEmpty())
                                <span class="muted">Chưa có giá</span>
                            @elseif ($p->price_min == $p->price_max)
                                {{ $money($p->price_min) }}
                            @else
                                {{ $money($p->price_min) }} – {{ $money($p->price_max) }}
                            @endif
                        </td>
                        <td class="num">{{ number_format($p->variants->sum('stock'), 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($p->sold_count, 0, ',', '.') }}</td>
                        <td>@include('admin.partials.status', ['s' => $p->is_active ? 'visible' : 'hidden'])</td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.product.toggle', $p->id) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm">{{ $p->is_active ? 'Ẩn' : 'Hiện' }}<span class="sr-only"> {{ $p->name }}</span></button>
                                </form>
                                <a class="btn btn-sm" href="{{ route('admin.product.show', $p->id) }}">Xem</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $products])
    @endif
</section>
@endsection
