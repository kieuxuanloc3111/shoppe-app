@extends('admin.layouts.app')

@section('title', $brand ? 'Sửa thương hiệu' : 'Thêm thương hiệu')

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.brand.index') }}">Thương hiệu</a>
        <h1>{{ $brand ? 'Sửa thương hiệu' : 'Thêm thương hiệu' }}</h1>
    </div>
</div>

<section class="panel form">
    <form method="POST" action="{{ $brand ? route('admin.brand.update', $brand->id) : route('admin.brand.store') }}" class="panel-body">
        @csrf
        @if ($brand) @method('PUT') @endif

        @include('admin.partials.input', ['name' => 'name', 'label' => 'Tên thương hiệu', 'value' => $brand?->name, 'required' => true])

        <div class="form-actions">
            <button class="btn btn-primary">{{ $brand ? 'Lưu thay đổi' : 'Thêm thương hiệu' }}</button>
            <a class="btn" href="{{ route('admin.brand.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
