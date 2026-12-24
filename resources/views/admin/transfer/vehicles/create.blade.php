@extends('layouts.admin')
@section('page-title', 'Add Transfer Vehicle')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom"><div class="card-body">
<h5 class="mb-3">Vehicle type & capacity</h5>
<form action="{{ route('admin.transfer-vehicles.store') }}" method="POST">@csrf
@include('admin.transfer.vehicles._form', ['vehicle' => null, 'types' => $types])
<button type="submit" class="btn btn-primary">Save Vehicle</button>
<a href="{{ route('admin.transfer-vehicles.index') }}" class="btn btn-light">Cancel</a>
</form></div></div>
@include('admin.media.picker-modal')
@endsection
