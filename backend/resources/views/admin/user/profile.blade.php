@extends('admin.layouts.app')

@section('title', 'Hồ sơ của tôi')

@section('content')
<div class="page-head">
    <div>
        <h1>Hồ sơ của tôi</h1>
        <p class="sub">{{ $user->email }}</p>
    </div>
</div>

<section class="panel form">
    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="panel-body">
        @csrf
        <input type="hidden" name="email" value="{{ $user->email }}">

        <div class="field">
            <span class="label">Ảnh đại diện</span>
            <div class="cell-media">
                @if ($user->avatar)
                    <img class="avatar" src="{{ asset($user->avatar) }}" alt="Ảnh đại diện hiện tại">
                @endif
                <div>
                    <label for="avatar" class="sr-only">Chọn ảnh đại diện mới</label>
                    <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/gif">
                    <p class="hint">JPG, PNG hoặc GIF, tối đa 1 MB.</p>
                    @error('avatar')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="field-row">
            @include('admin.partials.input', ['name' => 'name', 'label' => 'Họ tên', 'value' => $user->name, 'required' => true])
            @include('admin.partials.input', ['name' => 'phone', 'label' => 'Số điện thoại', 'value' => $user->phone])
        </div>
        @include('admin.partials.input', ['name' => 'address', 'label' => 'Địa chỉ', 'value' => $user->address])

        <div class="field-row">
            <div class="field">
                <label for="id_country">Quốc gia</label>
                <select id="id_country" name="id_country" class="input">
                    <option value="">Chưa chọn</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected(old('id_country', $user->id_country) == $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>
            @include('admin.partials.input', ['name' => 'password', 'label' => 'Mật khẩu mới', 'type' => 'password', 'hint' => 'Để trống nếu không đổi. Tối thiểu 6 ký tự.', 'autocomplete' => 'new-password'])
        </div>

        <div class="form-actions">
            <button class="btn btn-primary">Lưu hồ sơ</button>
        </div>
    </form>
</section>
@endsection
