@extends('admin.layouts.app')

@section('title', 'Sửa ' . $user->name)

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.user.index') }}">Danh sách người dùng</a>
        <h1>{{ $user->name }}</h1>
        <p class="sub">Tham gia ngày {{ $user->created_at?->format('d/m/Y') }}</p>
    </div>
</div>

<section class="panel form">
    <form method="POST" action="{{ route('admin.user.update', $user->id) }}" class="panel-body">
        @csrf @method('PUT')

        <div class="field-row">
            @include('admin.partials.input', ['name' => 'name', 'label' => 'Họ tên', 'value' => $user->name, 'required' => true])
            @include('admin.partials.input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'value' => $user->email, 'required' => true])
        </div>
        <div class="field-row">
            @include('admin.partials.input', ['name' => 'phone', 'label' => 'Số điện thoại', 'value' => $user->phone])
            @include('admin.partials.input', ['name' => 'password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'value' => '', 'hint' => 'Để trống nếu không đổi. Tối thiểu 6 ký tự.', 'autocomplete' => 'new-password'])
        </div>
        @include('admin.partials.input', ['name' => 'address', 'label' => 'Địa chỉ', 'value' => $user->address])

        <div class="field-row">
            <div class="field">
                <label for="role">Vai trò</label>
                <select id="role" name="role" class="input">
                    <option value="user" @selected(old('role', $user->role) === 'user')>Thành viên</option>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Quản trị</option>
                </select>
                <p class="hint">Quản trị có toàn quyền trên trang này.</p>
            </div>
            <div class="field">
                <label for="status">Trạng thái</label>
                <select id="status" name="status" class="input">
                    <option value="active" @selected(old('status', $user->status) === 'active')>Đang hoạt động</option>
                    <option value="banned" @selected(old('status', $user->status) === 'banned')>Bị khóa</option>
                </select>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">Lưu thay đổi</button>
            <a class="btn" href="{{ route('admin.user.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
