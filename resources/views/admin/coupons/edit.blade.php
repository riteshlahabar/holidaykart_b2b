@extends('layouts.admin')

@section('title', 'Edit Coupon')
@section('page-title', 'Edit Coupon')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <form action="{{ route('admin.coupons.update', $coupon) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card card-custom">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Coupon Details</span>
                    <span class="badge bg-light text-dark">Used {{ $coupon->used_count }} time(s)</span>
                </div>
                <div class="card-body">
                    @include('admin.coupons._form')
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Update Coupon</button>
            </div>
        </form>
    </div>
</div>
@endsection
