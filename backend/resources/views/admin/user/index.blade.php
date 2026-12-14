@extends('admin.layouts.app')

@section('title', 'Người dùng')

@section('content')
@php $filtered = collect(request()->only('q', 'role', 'status'))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty(); @endphp

<div class="page-head">
    <div>
        <h1>Người dùng</h1>
        <p class="sub">Người dùng tự đăng ký trên ứng dụng mua sắm. Tại đây bạn sửa thông tin, phân quyền hoặc khóa tài khoản.</p>
    </div>
</div>

<section class="panel">
    <form class="filters" method="GET" action="{{ route('admin.user.index') }}" role="search">
        <div class="field grow">
            <label for="q" class="label">Tìm người dùng</label>
            <input id="q" name="q" class="input" value="{{ request('q') }}" placeholder="Tên, email hoặc số điện thoại">
        </div>
        <div class="field">
            <label for="role" class="label">Vai trò</label>
            <select id="role" name="role" class="input">
                <option value="">Tất cả</option>
                <option value="user" @selected(request('role') === 'user')>Thành viên</option>
                <option value="admin" @selected(request('role') === 'admin')>Quản trị</option>
            </select>
        </div>
        <div class="field">
            <label for="status" class="label">Trạng thái</label>
            <select id="status" name="status" class="input">
                <option value="">Tất cả</option>
                <option value="active" @selected(request('status') === 'active')>Đang hoạt động</option>
                <option value="banned" @selected(request('status') === 'banned')>Bị khóa</option>
            </select>
        </div>
        <button class="btn">Lọc</button>
        @if ($filtered)<a class="btn" href="{{ route('admin.user.index') }}">Xóa lọc</a>@endif
    </form>

    @if ($users->isEmpty())
        <div class="empty">
            <strong>Không có người dùng nào khớp bộ lọc</strong>
            <p>Thử từ khóa khác hoặc <a href="{{ route('admin.user.index') }}">xem tất cả người dùng</a>.</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Người dùng</th>
                    <th>Điện thoại</th>
                    <th>Gian hàng</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Ngày tham gia</th>
                    <th><span class="sr-only">Thao tác</span></th>
                </tr>
                </thead>
                <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <a class="title" href="{{ route('admin.user.edit', $user->id) }}">{{ $user->name }}</a>
                            <span class="meta">{{ $user->email }}</span>
                        </td>
                        <td class="nowrap">{{ $user->phone ?: '—' }}</td>
                        <td>
                            @if ($user->shop)
                                {{ $user->shop->name }}
                                @include('admin.partials.status', ['s' => $user->shop->status, 'kind' => 'shop'])
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td><span class="badge plain">{{ $user->role === 'admin' ? 'Quản trị' : 'Thành viên' }}</span></td>
                        <td>@include('admin.partials.status', ['s' => $user->status])</td>
                        <td class="nowrap">{{ $user->created_at?->format('d/m/Y') }}</td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.user.edit', $user->id) }}">Sửa</a>
                                @if ($user->role !== 'admin')
                                    <form method="POST" action="{{ route('admin.user.delete', $user->id) }}"
                                          data-confirm="Xóa vĩnh viễn tài khoản &quot;{{ $user->name }}&quot;? Gian hàng và đơn hàng của người này cũng bị xóa theo. Nếu chỉ muốn chặn, hãy khóa tài khoản."
                                          data-confirm-label="Xóa người dùng">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-danger">Xóa<span class="sr-only"> {{ $user->name }}</span></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $users])
    @endif
</section>
@endsection
