@extends('layouts.admin')

@section('title', 'Add Activity')
@section('page-title', 'Create Activity')

@section('content')
<div class="row">
    <div class="col-xl-11 mx-auto">
        @if($errors->any())
            <div class="alert alert-danger">Please fix the errors below.</div>
        @endif
        <form action="{{ route('admin.activities.store') }}" method="POST" id="activityForm" class="activity-admin-form">
            @csrf
            @include('admin.activities._form', ['activity' => null])
            <div class="d-flex justify-content-end gap-2 mb-5">
                <a href="{{ route('admin.activities.index') }}" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary btn-lg px-5"><i class="bi bi-check2-circle me-2"></i>Create Activity</button>
            </div>
        </form>
    </div>
</div>
@include('admin.media.picker-modal')
@endsection

@section('scripts')
<script src="{{ asset('admin_assets/js/activity-form.js') }}?v=18"></script>
@endsection
