@extends('admin.layouts.app')

@section('title', $country ? 'Sửa quốc gia' : 'Thêm quốc gia')

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.country.index') }}">Quốc gia</a>
        <h1>{{ $country ? 'Sửa quốc gia' : 'Thêm quốc gia' }}</h1>
    </div>
</div>

<section class="panel form">
    <form method="POST" action="{{ $country ? route('admin.country.update', $country->id) : route('admin.country.store') }}" class="panel-body">
        @csrf
        @if ($country) @method('PUT') @endif

        @include('admin.partials.input', ['name' => 'name', 'label' => 'Tên quốc gia', 'value' => $country?->name, 'required' => true])

        <div class="form-actions">
            <button class="btn btn-primary">{{ $country ? 'Lưu thay đổi' : 'Thêm quốc gia' }}</button>
            <a class="btn" href="{{ route('admin.country.index') }}">Hủy</a>
        </div>
    </form>
</section>
@endsection
