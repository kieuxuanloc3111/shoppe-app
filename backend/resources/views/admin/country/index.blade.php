@extends('admin.layouts.app')

@section('title', 'Quốc gia')

@section('content')
<div class="page-head">
    <div>
        <h1>Quốc gia</h1>
        <p class="sub">Danh sách quốc gia người dùng chọn trong hồ sơ.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('admin.country.create') }}">Thêm quốc gia</a>
    </div>
</div>

<section class="panel">
    @if ($countries->isEmpty())
        <div class="empty">
            <strong>Chưa có quốc gia nào</strong>
            <p>Thêm quốc gia để người dùng chọn trong hồ sơ.</p>
            <a class="btn btn-primary" href="{{ route('admin.country.create') }}">Thêm quốc gia</a>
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
                @foreach ($countries as $item)
                    <tr>
                        <td><a class="title" href="{{ route('admin.country.edit', $item->id) }}">{{ $item->name }}</a></td>
                        @isset($productCounts)<td class="num">{{ number_format($productCounts[$item->id] ?? 0, 0, ',', '.') }}</td>@endisset
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.country.edit', $item->id) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.country.destroy', $item->id) }}"
                                      data-confirm="Xóa quốc gia &quot;{{ $item->name }}&quot;?" data-confirm-label="Xóa">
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
