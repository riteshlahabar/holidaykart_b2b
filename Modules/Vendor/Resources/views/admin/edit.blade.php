@extends('layouts.admin')
@section('title', 'Edit B2B Vendor')
@section('page-title', 'Edit B2B Vendor: '.$vendor->business_name)

@section('content')
<div class="card card-custom">
    <div class="card-header">Edit Vendor Details</div>
    <div class="card-body">
        <form action="{{ route('admin.b2b-vendors.update', $vendor) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('agent::admin.form')
            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('admin.b2b-vendors.show', $vendor) }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
