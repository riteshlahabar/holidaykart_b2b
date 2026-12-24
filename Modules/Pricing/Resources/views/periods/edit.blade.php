@extends('layouts.admin')
@section('title', 'Edit Package Price Change')
@section('page-title', 'Edit Package Price Change')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <form action="{{ route('admin.package-price-periods.update', $period) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card card-custom">
                <div class="card-header">Price Change Details</div>
                <div class="card-body">
                    @include('pricing::periods.form')
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.package-price-periods.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Save</button>
            </div>
        </form>
    </div>
</div>
@endsection
