@extends('admin.layouts.app')

@section('title', $category ? 'Sửa danh mục' : 'Thêm danh mục')

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.category.index') }}">Ngành hàng</a>
        <h1>{{ $category ? 'Sửa danh mục' : 'Thêm danh mục' }}</h1>
    </div>
</div>

<section class="panel form">
    <form method="POST" action="{{ $category ? route('admin.category.update', $category->id) : route('admin.category.store') }}" class="panel-body">
        @csrf
        @if ($category) @method('PUT') @endif

        @include('admin.partials.input', ['name' => 'name', 'label' => 'Tên danh mục', 'value' => $category?->name, 'required' => true])

        <div class="field">
            <label for="parent_id">Danh mục cha</label>
            <select id="parent_id" name="parent_id" class="input" @error('parent_id') aria-invalid="true" @enderror>
                <option value="">Không có (danh mục gốc)</option>
                @foreach ($parents as $p)
                    <option value="{{ $p->id }}" @selected(old('parent_id', $category?->parent_id) == $p->id)>{{ str_repeat('— ', $p->depth) }}{{ $p->name }}</option>
                @endforeach
            </select>
            @error('parent_id')<p class="error">{{ $message }}</p>@enderror
        </div>

        @include('admin.partials.input', [
            'name' => 'commission_rate', 'label' => 'Hoa hồng (%)', 'type' => 'number',
            'value' => $category ? (float) $category->commission_rate : 0,
            'attrs' => ['step' => '0.01', 'min' => '0', 'max' => '100', 'inputmode' => 'decimal'],
            'hint' => 'Phần trăm sàn thu trên giá trị đơn của sản phẩm thuộc danh mục này.',
        ])

        <div class="form-actions">
            <button class="btn btn-primary">{{ $category ? 'Lưu thay đổi' : 'Thêm danh mục' }}</button>
            <a class="btn" href="{{ route('admin.category.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
