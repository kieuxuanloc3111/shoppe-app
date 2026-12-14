@extends('admin.layouts.app')

@section('title', 'Bài viết')

@section('content')
<div class="page-head">
    <div>
        <h1>Bài viết</h1>
        <p class="sub">Tin tức và hướng dẫn hiển thị trên ứng dụng mua sắm.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('admin.blog.create') }}">Viết bài mới</a>
    </div>
</div>

<section class="panel">
    @if ($blogs->isEmpty())
        <div class="empty">
            <strong>Chưa có bài viết nào</strong>
            <p>Viết bài đầu tiên để giới thiệu khuyến mãi hoặc hướng dẫn mua hàng cho người dùng.</p>
            <a class="btn btn-primary" href="{{ route('admin.blog.create') }}">Viết bài mới</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Bài viết</th>
                    <th>Ngày đăng</th>
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($blogs as $blog)
                    <tr>
                        <td>
                            <div class="cell-media">
                                @if ($blog->image)
                                    <img class="thumb" src="{{ asset($blog->image) }}" alt="" loading="lazy">
                                @else
                                    <span class="thumb" aria-hidden="true"></span>
                                @endif
                                <div>
                                    <a class="title" href="{{ route('admin.blog.edit', $blog->id) }}">{{ $blog->title }}</a>
                                    <span class="meta">{{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($blog->description ?? '')), 110) ?: 'Chưa có nội dung' }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="nowrap">{{ $blog->created_at?->format('d/m/Y') }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.blog.edit', $blog->id) }}">Sửa</a>
                                <form method="POST" action="{{ route('admin.blog.delete', $blog->id) }}"
                                      data-confirm="Xóa bài viết &quot;{{ $blog->title }}&quot;? Bài sẽ biến mất khỏi ứng dụng mua sắm."
                                      data-confirm-label="Xóa bài viết">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Xóa<span class="sr-only"> {{ $blog->title }}</span></button>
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
