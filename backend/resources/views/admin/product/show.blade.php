@extends('admin.layouts.app')

@section('title', $product->name)

@section('content')
@php $money = fn ($v) => number_format((float) $v, 0, ',', '.') . ' ₫'; @endphp

<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.product.index') }}">Danh sách sản phẩm</a>
        <h1>{{ $product->name }}</h1>
        <p class="sub">#{{ $product->id }}, đăng ngày {{ $product->created_at?->format('d/m/Y') }}</p>
    </div>
    <div class="actions">
        <form method="POST" action="{{ route('admin.product.toggle', $product->id) }}">
            @csrf @method('PATCH')
            <button class="btn {{ $product->is_active ? '' : 'btn-primary' }}">{{ $product->is_active ? 'Ẩn sản phẩm' : 'Hiện sản phẩm' }}</button>
        </form>
        <form method="POST" action="{{ route('admin.product.delete', $product->id) }}"
              data-confirm="Sản phẩm sẽ bị gỡ khỏi cửa hàng và danh sách quản trị. Đơn hàng cũ vẫn giữ nguyên thông tin."
              data-confirm-label="Xóa sản phẩm">
            @csrf @method('DELETE')
            <button class="btn btn-danger">Xóa sản phẩm</button>
        </form>
    </div>
</div>

<div class="grid-2">
    <div>
        <section class="panel">
            <div class="panel-head">
                <h2>Phân loại và giá</h2>
                <span class="muted small">Do người bán quản lý</span>
            </div>
            @if ($product->variants->isEmpty())
                <div class="empty">
                    <strong>Sản phẩm chưa có phân loại</strong>
                    <p>Người mua chưa thể đặt sản phẩm này cho tới khi người bán thêm giá và tồn kho.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Phân loại</th>
                            <th>SKU</th>
                            <th class="num">Giá</th>
                            <th class="num">Tồn kho</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($product->variants as $v)
                            <tr>
                                <td>{{ $v->option_values ? collect($v->option_values)->map(fn ($val, $k) => "$k: $val")->implode(', ') : 'Mặc định' }}</td>
                                <td>{{ $v->sku ?: '—' }}</td>
                                <td class="money">{{ $money($v->price) }}</td>
                                <td class="num">
                                    @if ($v->stock == 0)
                                        <span class="badge wait">Hết hàng</span>
                                    @else
                                        {{ number_format($v->stock, 0, ',', '.') }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Hình ảnh</h2></div>
            <div class="panel-body">
                @if ($product->images->isEmpty())
                    <p class="muted">Sản phẩm chưa có hình ảnh.</p>
                @else
                    <div class="gallery">
                        @foreach ($product->images as $img)
                            <a href="{{ str_starts_with($img->url, 'http') ? $img->url : asset('upload/product/' . $img->url) }}" target="_blank" rel="noopener">
                                <img src="{{ str_starts_with($img->url, 'http') ? $img->url : asset('upload/product/' . $img->url) }}" alt="Ảnh {{ $loop->iteration }} của {{ $product->name }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Mô tả</h2></div>
            <div class="panel-body">
                @if (filled($product->description))
                    <div class="prose">{{ strip_tags($product->description) }}</div>
                @else
                    <p class="muted">Người bán chưa viết mô tả.</p>
                @endif
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>Thông tin</h2></div>
        <div class="panel-body">
            <dl class="facts">
                <dt>Hiển thị</dt>
                <dd>@include('admin.partials.status', ['s' => $product->is_active ? 'visible' : 'hidden'])</dd>
                <dt>Gian hàng</dt>
                <dd>
                    @if ($product->shop)
                        <a href="{{ route('admin.product.index', ['shop_id' => $product->shop->id]) }}">{{ $product->shop->name }}</a>
                        @include('admin.partials.status', ['s' => $product->shop->status, 'kind' => 'shop'])
                    @else
                        <span class="muted">Không rõ</span>
                    @endif
                </dd>
                <dt>Chủ shop</dt>
                <dd>{{ $product->shop->user->email ?? '—' }}</dd>
                <dt>Danh mục</dt>
                <dd>{{ $product->category->name ?? '—' }}</dd>
                <dt>Hoa hồng</dt>
                <dd class="num">{{ $product->category ? rtrim(rtrim(number_format($product->category->commission_rate, 2, ',', '.'), '0'), ',') . '%' : '—' }}</dd>
                <dt>Thương hiệu</dt>
                <dd>{{ $product->brand->name ?? '—' }}</dd>
                <dt>Slug</dt>
                <dd>{{ $product->slug }}</dd>
                <dt>Đã bán</dt>
                <dd class="num">{{ number_format($product->sold_count, 0, ',', '.') }}</dd>
                <dt>Lượt xem</dt>
                <dd class="num">{{ number_format($product->view_count, 0, ',', '.') }}</dd>
                <dt>Đánh giá</dt>
                <dd class="num">{{ $product->rating_avg > 0 ? number_format($product->rating_avg, 1, ',', '.') . ' / 5' : 'Chưa có' }}</dd>
            </dl>
            @if ($product->options->isNotEmpty())
                <h3 class="subhead">Tùy chọn</h3>
                <dl class="facts">
                    @foreach ($product->options as $opt)
                        <dt>{{ $opt->name }}</dt>
                        <dd>{{ implode(', ', (array) $opt->values) }}</dd>
                    @endforeach
                </dl>
            @endif
        </div>
    </section>
</div>
@endsection
