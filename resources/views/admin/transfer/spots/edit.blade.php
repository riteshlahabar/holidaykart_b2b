@extends('layouts.admin')
@section('page-title', 'Edit Transfer Spot')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom"><div class="card-body">
<form action="{{ route('admin.transfer-spots.update', $spot) }}" method="POST">@csrf @method('PUT')
@include('admin.transfer.spots._form', ['spot' => $spot, 'types' => $types])
<button type="submit" class="btn btn-primary">Update</button>
<a href="{{ route('admin.transfer-spots.index') }}" class="btn btn-light">Cancel</a>
</form></div></div>
@endsection
