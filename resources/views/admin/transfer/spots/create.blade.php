@extends('layouts.admin')
@section('page-title', 'Add Transfer Spot')
@section('content')
@include('admin.transfer._nav')
<div class="alert alert-secondary small mb-3">
    This page is for <strong>pickup/drop-off locations</strong> only.
    To add <strong>vehicle types and passenger capacity</strong>, go to
    <a href="{{ route('admin.transfer-vehicles.create') }}" class="alert-link">Add Vehicle</a>.
</div>
<div class="card card-custom"><div class="card-body">
<form action="{{ route('admin.transfer-spots.store') }}" method="POST">@csrf
@include('admin.transfer.spots._form', ['spot' => null, 'types' => $types])
<button type="submit" class="btn btn-primary">Save Spot</button>
<a href="{{ route('admin.transfer-spots.index') }}" class="btn btn-light">Cancel</a>
</form></div></div>
@endsection
