@extends('admin.layouts.app')

@section('title', 'Đơn #' . $order->id)

@section('content')
@php $money = fn ($v) => number_format((float) $v, 0, ',', '.') . ' ₫'; @endphp

<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.order.index') }}">Danh sách đơn hàng</a>
        <h1>Đơn #{{ $order->id }}</h1>
        <p class="sub">Đặt lúc {{ optional($order->placed_at ?? $order->created_at)->format('H:i, d/m/Y') }}</p>
    </div>
</div>

<div class="grid-2">
    <div>
        @foreach ($order->shopOrders as $so)
            <section class="panel">
                <div class="panel-head">
                    <h2>{{ $so->shop->name ?? 'Shop #' . $so->shop_id }}</h2>
                    @include('admin.partials.status', ['s' => $so->status])
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="num">Đơn giá</th>
                            <th class="num">SL</th>
                            <th class="num">Thành tiền</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($so->items as $item)
                            <tr>
                                <td>
                                    @if ($item->product_id)
                                        <a class="title" href="{{ route('admin.product.show', $item->product_id) }}">{{ $item->name }}</a>
                                    @else
                                        <span class="title">{{ $item->name }}</span>
                                        <span class="meta">Sản phẩm đã bị xóa</span>
                                    @endif
                                </td>
                                <td class="money">{{ $money($item->unit_price) }}</td>
                                <td class="num">{{ $item->qty }}</td>
                                <td class="money">{{ $money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="panel-body">
                    <div class="totals">
                        <div><span class="muted">Tiền hàng</span><span class="money">{{ $money($so->subtotal) }}</span></div>
                        <div><span class="muted">Phí vận chuyển</span><span class="money">{{ $money($so->shipping_fee) }}</span></div>
                        @if ($so->fee)
                            <div><span class="muted">Hoa hồng sàn</span><span class="money">{{ $money($so->fee->commission) }}</span></div>
                            <div><span class="muted">Phí thanh toán</span><span class="money">{{ $money($so->fee->payment_fee) }}</span></div>
                            <div><span class="muted">Phí dịch vụ</span><span class="money">{{ $money($so->fee->tech_fee) }}</span></div>
                            <div><span class="muted">Phí hạ tầng</span><span class="money">{{ $money($so->fee->infra_fee) }}</span></div>
                            <div><span>Sàn thu</span><span class="money">{{ $money($so->fee->platform_total) }}</span></div>
                            <div class="sum"><span>Người bán nhận</span><span class="money">{{ $money($so->fee->seller_earning) }}</span></div>
                        @else
                            <div class="sum"><span>Phí sàn</span><span class="muted">Chưa tính</span></div>
                        @endif
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    <div>
        <section class="panel">
            <div class="panel-head"><h2>Thanh toán</h2>@include('admin.partials.status', ['s' => $order->payment_status, 'kind' => 'payment'])</div>
            <div class="panel-body">
                <dl class="facts">
                    <dt>Phương thức</dt>
                    <dd>{{ strtoupper($order->payment_method ?? '') ?: 'Chưa chọn' }}</dd>
                    <dt>Tổng đơn</dt>
                    <dd class="num"><strong>{{ $money($order->grand_total) }}</strong></dd>
                </dl>
                @if ($order->payments->isNotEmpty())
                    <h3 class="subhead">Giao dịch</h3>
                    <table>
                        <tbody>
                        @foreach ($order->payments as $pay)
                            <tr>
                                <td>
                                    {{ strtoupper($pay->gateway) }}
                                    <span class="meta">{{ $pay->gateway_txn_id ?: 'Chưa có mã giao dịch' }}, {{ $pay->created_at?->format('d/m H:i') }}</span>
                                </td>
                                <td>
                                    @include('admin.partials.status', ['s' => $pay->status])
                                    {{-- khách đã trả nhưng đơn hủy / trả trùng / trả thừa → admin hoàn tay qua VNPay --}}
                                    @if ($pay->refund_due)
                                        <span class="meta"><strong>Cần hoàn tiền cho khách</strong></span>
                                    @endif
                                </td>
                                <td class="money">{{ $money($pay->amount) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Người mua và nhận hàng</h2></div>
            <div class="panel-body">
                <dl class="facts">
                    <dt>Người mua</dt>
                    <dd>
                        @if ($order->buyer)
                            <a href="{{ route('admin.user.edit', $order->buyer->id) }}">{{ $order->buyer->name }}</a>
                            <span class="meta">{{ $order->buyer->email }}</span>
                        @else
                            <span class="muted">Tài khoản đã xóa</span>
                        @endif
                    </dd>
                    <dt>Người nhận</dt>
                    <dd>{{ $order->receiver_name }}</dd>
                    <dt>Điện thoại</dt>
                    <dd>{{ $order->receiver_phone }}</dd>
                    <dt>Địa chỉ</dt>
                    <dd>{{ $order->receiver_address }}</dd>
                </dl>
            </div>
        </section>
    </div>
</div>
@endsection
