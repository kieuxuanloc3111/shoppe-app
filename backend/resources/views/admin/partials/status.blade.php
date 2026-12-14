@php
    // One place for every status label + tone (ok = jade, wait = marigold, bad = lacquer, '' = neutral)
    $map = [
        'active'    => ['Đang hoạt động', 'ok'],
        'banned'    => ['Bị khóa', 'bad'],
        'suspended' => ['Tạm khóa', 'bad'],
        'pending'   => ['Chờ xử lý', 'wait'],
        'confirmed' => ['Đã xác nhận', ''],
        'shipping'  => ['Đang giao', ''],
        'delivered' => ['Đã giao', ''],
        'completed' => ['Hoàn thành', 'ok'],
        'cancelled' => ['Đã hủy', 'bad'],
        'paid'      => ['Đã thanh toán', 'ok'],
        'failed'    => ['Thất bại', 'bad'],
        'refunded'  => ['Đã hoàn tiền', ''],
        'success'   => ['Thành công', 'ok'],
        'visible'   => ['Đang bán', 'ok'],
        'hidden'    => ['Đang ẩn', ''],
    ];
    $overrides = ['shop' => ['pending' => 'Chờ duyệt'], 'payment' => ['pending' => 'Chờ thanh toán']];
    [$label, $tone] = $map[$s] ?? [$s, ''];
    $label = $overrides[$kind ?? ''][$s] ?? $label;
@endphp
<span class="badge {{ $tone }}">{{ $label }}</span>
