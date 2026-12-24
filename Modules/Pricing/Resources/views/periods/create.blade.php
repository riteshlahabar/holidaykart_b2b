@extends('layouts.admin')
@section('title', 'Add Package Price Change')
@section('page-title', 'Add Package Price Change')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <form action="{{ route('admin.package-price-periods.store') }}" method="POST">
            @csrf
            <div class="card card-custom">
                <div class="card-header">Price Change Details</div>
                <div class="card-body">
                    @include('pricing::periods.form', ['period' => null])
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.package-price-periods.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Add Price Change</button>
            </div>
        </form>
    </div>
</div>
@endsection
