@extends('layouts.admin')

@section('title', 'Create Coupon')
@section('page-title', 'Create Coupon')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <form action="{{ route('admin.coupons.store') }}" method="POST">
            @csrf
            <div class="card card-custom">
                <div class="card-header">Coupon Details</div>
                <div class="card-body">
                    @include('admin.coupons._form')
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Create Coupon</button>
            </div>
        </form>
    </div>
</div>
@endsection
