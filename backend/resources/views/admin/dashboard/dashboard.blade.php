@extends('admin.layouts.app')

@section('title', 'Tổng quan')

@section('content')
@php $n = fn ($v) => number_format($v, 0, ',', '.'); @endphp

<div class="page-head">
    <div>
        <h1>Tổng quan</h1>
        <p class="sub">Số liệu tính đến {{ now()->format('H:i, d/m/Y') }}.</p>
    </div>
</div>

<section class="strip" aria-label="Số liệu chính">
    <a href="{{ route('admin.user.index') }}">
        <span class="label">Người dùng</span>
        <span class="count">{{ $n($counts['users']) }}</span>
        <span class="note">{{ $counts['users_banned'] ? $n($counts['users_banned']) . ' tài khoản bị khóa' : 'Không có tài khoản bị khóa' }}</span>
    </a>
    <a href="{{ route('admin.shop.index', $counts['shops_pending'] ? ['status' => 'pending'] : []) }}">
        <span class="label">Gian hàng</span>
        <span class="count">{{ $n($counts['shops']) }}</span>
        <span class="note {{ $counts['shops_pending'] ? 'attn' : '' }}">{{ $counts['shops_pending'] ? $n($counts['shops_pending']) . ' chờ duyệt' : 'Không có gian hàng chờ duyệt' }}</span>
    </a>
    <a href="{{ route('admin.product.index') }}">
        <span class="label">Sản phẩm</span>
        <span class="count">{{ $n($counts['products']) }}</span>
        <span class="note">{{ $n($counts['products_hidden']) }} đang ẩn</span>
    </a>
    <a href="{{ route('admin.order.index') }}">
        <span class="label">Đơn hàng</span>
        <span class="count">{{ $n($counts['orders']) }}</span>
        <span class="note">{{ $n($counts['orders_unpaid']) }} chờ thanh toán</span>
    </a>
</section>

<div class="grid-2">
    <section class="panel">
        <div class="panel-head">
            <h2>Đơn hàng mới nhất</h2>
            <a href="{{ route('admin.order.index') }}" class="small">Xem tất cả đơn</a>
        </div>
        @if ($recentOrders->isEmpty())
            <div class="empty">
                <strong>Chưa có đơn hàng nào</strong>
                <p>Đơn sẽ xuất hiện ở đây ngay khi người mua đặt hàng trên cửa hàng.</p>
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Người mua</th>
                        <th>Trạng thái</th>
                        <th>Thanh toán</th>
                        <th class="num">Tổng tiền</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($recentOrders as $order)
                        <tr>
                            <td>
                                <a class="title" href="{{ route('admin.order.show', $order->id) }}">#{{ $order->id }}</a>
                                <span class="meta">{{ optional($order->placed_at ?? $order->created_at)->format('d/m H:i') }}</span>
                            </td>
                            <td>{{ $order->buyer->name ?? 'Đã xóa' }}</td>
                            <td>
                                @foreach ($order->shopOrders->pluck('status')->unique() as $s)
                                    @include('admin.partials.status', ['s' => $s])
                                @endforeach
                            </td>
                            <td>@include('admin.partials.status', ['s' => $order->payment_status, 'kind' => 'payment'])</td>
                            <td class="money">{{ $n($order->grand_total) }} ₫</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Gian hàng chờ duyệt</h2>
            @if ($counts['shops_pending'] > $pendingShops->count())
                <a href="{{ route('admin.shop.index', ['status' => 'pending']) }}" class="small">Xem cả {{ $n($counts['shops_pending']) }}</a>
            @endif
        </div>
        @if ($pendingShops->isEmpty())
            <div class="empty">
                <strong>Không có gian hàng chờ duyệt</strong>
                <p>Khi người bán mở gian hàng mới, yêu cầu duyệt sẽ hiện ở đây.</p>
            </div>
        @else
            <table>
                <tbody>
                @foreach ($pendingShops as $shop)
                    <tr>
                        <td>
                            <span class="title">{{ $shop->name }}</span>
                            <span class="meta">{{ $shop->user->email ?? 'Không rõ chủ shop' }}</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.shop.approve', $shop->id) }}" class="row-actions">
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-primary">Duyệt</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
