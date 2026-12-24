@extends('layouts.admin')
@section('title', 'Edit Vehicle Type')
@section('page-title', 'Edit Vehicle Type')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-body">
        <form action="{{ route('admin.transfer-vehicle-types.update', $type) }}" method="POST">
            @csrf @method('PUT')
            @include('admin.transfer.vehicle-types._form', ['type' => $type])
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Update type</button>
                <a href="{{ route('admin.transfer-vehicle-types.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
