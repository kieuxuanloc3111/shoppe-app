@extends('admin.layouts.app')

@section('title', 'Đơn hàng')

@section('content')
@php
    $money = fn ($v) => number_format((float) $v, 0, ',', '.') . ' ₫';
    $filtered = collect(request()->only('q', 'status', 'payment_status'))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
    $statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'delivered' => 'Đã giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy'];
    $payLabels = ['pending' => 'Chờ thanh toán', 'paid' => 'Đã thanh toán', 'failed' => 'Thất bại', 'refunded' => 'Đã hoàn tiền'];
@endphp

<div class="page-head">
    <div>
        <h1>Đơn hàng</h1>
        <p class="sub">Mỗi đơn có thể gồm nhiều gian hàng, mỗi gian hàng xử lý phần của mình. Trang này chỉ để theo dõi.</p>
    </div>
</div>

<section class="panel">
    <form class="filters" method="GET" action="{{ route('admin.order.index') }}" role="search">
        <div class="field grow">
            <label for="q" class="label">Tìm đơn</label>
            <input id="q" name="q" class="input" value="{{ request('q') }}" placeholder="Mã đơn, tên hoặc số điện thoại người nhận, email người mua">
        </div>
        <div class="field">
            <label for="status" class="label">Trạng thái giao hàng</label>
            <select id="status" name="status" class="input">
                <option value="">Tất cả</option>
                @foreach ($statusLabels as $k => $label)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="payment_status" class="label">Thanh toán</label>
            <select id="payment_status" name="payment_status" class="input">
                <option value="">Tất cả</option>
                @foreach ($payLabels as $k => $label)
                    <option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn">Lọc</button>
        @if ($filtered)<a class="btn" href="{{ route('admin.order.index') }}">Xóa lọc</a>@endif
    </form>

    @if ($orders->isEmpty())
        <div class="empty">
            @if ($filtered)
                <strong>Không có đơn nào khớp bộ lọc</strong>
                <p>Bỏ bớt điều kiện hoặc <a href="{{ route('admin.order.index') }}">xem tất cả đơn</a>.</p>
            @else
                <strong>Chưa có đơn hàng nào</strong>
                <p>Đơn sẽ xuất hiện ở đây ngay khi người mua đặt hàng trên cửa hàng.</p>
            @endif
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Người mua</th>
                    <th>Người nhận</th>
                    <th>Gian hàng</th>
                    <th>Thanh toán</th>
                    <th class="num">Tổng tiền</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="nowrap">
                            <a class="title" href="{{ route('admin.order.show', $order->id) }}">#{{ $order->id }}</a>
                            <span class="meta">{{ optional($order->placed_at ?? $order->created_at)->format('d/m/Y H:i') }}</span>
                        </td>
                        <td>
                            {{ $order->buyer->name ?? 'Đã xóa' }}
                            <span class="meta">{{ $order->buyer->email ?? '' }}</span>
                        </td>
                        <td>
                            {{ $order->receiver_name }}
                            <span class="meta">{{ $order->receiver_phone }}</span>
                        </td>
                        <td>
                            @foreach ($order->shopOrders as $so)
                                <div class="nowrap">{{ $so->shop->name ?? 'Shop #' . $so->shop_id }} @include('admin.partials.status', ['s' => $so->status])</div>
                            @endforeach
                        </td>
                        <td>
                            @include('admin.partials.status', ['s' => $order->payment_status, 'kind' => 'payment'])
                            <span class="meta">{{ strtoupper($order->payment_method ?? '') ?: 'Chưa chọn' }}</span>
                        </td>
                        <td class="money">{{ $money($order->grand_total) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $orders])
    @endif
</section>
@endsection
