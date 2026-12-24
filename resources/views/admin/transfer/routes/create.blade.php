@extends('layouts.admin')
@section('title', 'Add Transfer Route')
@section('page-title', 'Add Transfer Route')
@section('content')
@include('admin.transfer._nav')
<div class="alert alert-light border small mb-3">
    Customers choose vehicles on the booking page. Manage types and capacity under
    <a href="{{ route('admin.transfer-vehicles.index') }}">Vehicles</a> or
    <a href="{{ route('admin.transfer-vehicles.create') }}">add a vehicle</a>.
</div>
<div class="card card-custom">
    <div class="card-body">
        <form action="{{ route('admin.transfer-routes.store') }}" method="POST">
            @csrf
            @include('admin.transfer.routes._form')
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Save Route</button>
                <a href="{{ route('admin.transfer-routes.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('admin.media.picker-modal')
@endsection
