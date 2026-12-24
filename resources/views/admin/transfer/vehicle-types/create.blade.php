@extends('layouts.admin')
@section('title', 'Add Vehicle Type')
@section('page-title', 'Add Vehicle Type')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-body">
        <form action="{{ route('admin.transfer-vehicle-types.store') }}" method="POST">
            @csrf
            @include('admin.transfer.vehicle-types._form')
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Save type</button>
                <a href="{{ route('admin.transfer-vehicle-types.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
