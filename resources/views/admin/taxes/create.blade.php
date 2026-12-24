@extends('layouts.admin')

@section('title', 'Add Tax')
@section('page-title', 'Add Tax')

@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto">
        <form action="{{ route('admin.taxes.store') }}" method="POST">
            @csrf
            <div class="card card-custom">
                <div class="card-header">Tax Details</div>
                <div class="card-body">
                    @include('admin.taxes._form')
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-3 mb-5">
                <a href="{{ route('admin.taxes.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4">Save Tax</button>
            </div>
        </form>
    </div>
</div>
@endsection
