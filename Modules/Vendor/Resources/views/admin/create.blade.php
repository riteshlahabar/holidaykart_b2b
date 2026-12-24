@extends('layouts.admin')
@section('title', 'Add B2B Vendor')
@section('page-title', 'Add B2B Vendor')

@section('content')
<div class="card card-custom">
    <div class="card-header">Vendor Details</div>
    <div class="card-body">
        <p class="text-muted">The vendor is approved at once and gets an email with a link to set the password.</p>
        <form action="{{ route('admin.b2b-vendors.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('agent::admin.form', ['vendor' => null])
            <div class="mt-4 pt-3 border-top d-flex gap-2">
                <button type="submit" class="btn btn-primary">Add Vendor</button>
                <a href="{{ route('admin.b2b-vendors.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
