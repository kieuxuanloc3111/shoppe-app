@extends('admin.layouts.app')

@section('title', 'Thương hiệu')

@section('content')
<div class="page-head">
    <div>
        <h1>Thương hiệu</h1>
        <p class="sub">Người bán chọn thương hiệu khi đăng sản phẩm.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('admin.brand.create') }}">Thêm thương hiệu</a>
    </div>
</div>

<section class="panel">
    @if ($brands->isEmpty())
        <div class="empty">
            <strong>Chưa có thương hiệu nào</strong>
            <p>Thêm thương hiệu để người bán gắn vào sản phẩm.</p>
            <a class="btn btn-primary" href="{{ route('admin.brand.create') }}">Thêm thương hiệu</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Tên</th>
                    @isset($productCounts)<th class="num">Sản phẩm</th>@endisset
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($brands as $item)
                    <tr>
                        <td><a class="title" href="{{ route('admin.brand.edit', $item->id) }}">{{ $item->name }}</a></td>
                        @isset($productCounts)<td class="num">{{ number_format($productCounts[$item->id] ?? 0, 0, ',', '.') }}</td>@endisset
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.brand.edit', $item->id) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.brand.delete', $item->id) }}"
                                      data-confirm="Xóa thương hiệu &quot;{{ $item->name }}&quot;?" data-confirm-label="Xóa">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Xóa<span class="sr-only"> {{ $item->name }}</span></button>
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
