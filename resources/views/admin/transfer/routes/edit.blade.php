@extends('layouts.admin')
@section('title', 'Edit Transfer Route')
@section('page-title', 'Edit Transfer Route')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom">
    <div class="card-body">
        <form action="{{ route('admin.transfer-routes.update', $route) }}" method="POST">
            @csrf
            @method('PUT')
            @include('admin.transfer.routes._form', ['route' => $route])
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Update Route</button>
                <a href="{{ route('admin.transfer-routes.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
</div>
@include('admin.media.picker-modal')
@endsection
