@extends('admin.layouts.app')

@section('title', 'Ngành hàng')

@section('content')
<div class="page-head">
    <div>
        <h1>Ngành hàng</h1>
        <p class="sub">Cây danh mục sản phẩm và mức hoa hồng sàn thu trên mỗi ngành.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('admin.category.create') }}">Thêm danh mục</a>
    </div>
</div>

<section class="panel">
    @if ($categories->isEmpty())
        <div class="empty">
            <strong>Chưa có danh mục nào</strong>
            <p>Người bán cần ít nhất một danh mục để đăng sản phẩm. Bắt đầu với các ngành lớn, sau đó thêm danh mục con.</p>
            <a class="btn btn-primary" href="{{ route('admin.category.create') }}">Thêm danh mục đầu tiên</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Tên danh mục</th>
                    <th>Slug</th>
                    <th class="num">Hoa hồng</th>
                    <th class="num">Sản phẩm</th>
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($categories as $c)
                    @php $count = $productCounts[$c->id] ?? 0; @endphp
                    <tr>
                        <td>
                            <span class="indent" style="--d: {{ $c->depth }}"></span>@if ($c->depth)<span class="branch" aria-hidden="true">└</span>@endif<a class="title" href="{{ route('admin.category.edit', $c->id) }}">{{ $c->name }}</a>
                        </td>
                        <td class="muted">{{ $c->slug }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format($c->commission_rate, 2, ',', '.'), '0'), ',') }}%</td>
                        <td class="num">
                            @if ($count)
                                <a href="{{ route('admin.product.index', ['category_id' => $c->id]) }}">{{ number_format($count, 0, ',', '.') }}</a>
                            @else
                                <span class="muted">0</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.category.edit', $c->id) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.category.delete', $c->id) }}"
                                      data-confirm="Xóa danh mục &quot;{{ $c->name }}&quot;? Danh mục con (nếu có) sẽ trở thành danh mục gốc."
                                      data-confirm-label="Xóa danh mục">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Xóa<span class="sr-only"> {{ $c->name }}</span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
