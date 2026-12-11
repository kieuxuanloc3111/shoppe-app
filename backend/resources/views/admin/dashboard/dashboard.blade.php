@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-breadcrumb">
    <div class="row">
        <div class="col-12 align-self-center">
            <h4 class="page-title">Dashboard</h4>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        @foreach ($stats as $label => $count)
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title m-b-5">{{ $label }}</h5>
                        <h2 class="font-light">{{ number_format($count) }}</h2>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
