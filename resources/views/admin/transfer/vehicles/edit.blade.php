@extends('layouts.admin')
@section('page-title', 'Edit Transfer Vehicle')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom"><div class="card-body">
<form action="{{ route('admin.transfer-vehicles.update', $vehicle) }}" method="POST">@csrf @method('PUT')
@include('admin.transfer.vehicles._form', ['vehicle' => $vehicle, 'types' => $types])
<button type="submit" class="btn btn-primary">Update Vehicle</button>
<a href="{{ route('admin.transfer-vehicles.index') }}" class="btn btn-light">Cancel</a>
</form></div></div>
@include('admin.media.picker-modal')
@endsection
