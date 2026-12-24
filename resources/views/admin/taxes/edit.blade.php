@extends('layouts.admin')

@section('title', 'Edit Tax')
@section('page-title', 'Edit Tax')

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <form action="{{ route('admin.taxes.update', $tax) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card card-custom">
                <div class="card-header">Tax Details</div>
                <div class="card-body">
                    @include('admin.taxes._form', ['tax' => $tax])
                </div>
            </div>
            @if($tax->packages_count > 0)
            <div class="alert alert-info mt-3 small">
                <i class="bi bi-info-circle me-1"></i>
                This tax is assigned to <strong>{{ $tax->packages_count }}</strong> package(s) / activity(ies).
                Changes apply to future bookings. Remove assignments from individual items if needed.
            </div>
            @endif
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.taxes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Update Tax</button>
            </div>
        </form>
    </div>
</div>
@endsection
