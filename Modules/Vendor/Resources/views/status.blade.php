@extends('agent::layouts.guest')
@section('title', 'Account Status')
@section('card-width', '860px')

@php($rejected = $vendor->status === Modules\Vendor\Enums\VendorStatus::Rejected)

@section('content')
<h4>{{ $vendor->business_name }}</h4>

@if (! $vendor->is_active)
    <div class="alert alert-danger mt-3" role="alert">Your account is switched off. Please contact Holiday Kart.</div>
@else
    @if ($rejected)
        <div class="alert alert-danger mt-3" role="alert">
            <strong>Your request was not approved.</strong>
            <div>Reason: {{ $vendor->rejection_reason }}</div>
            <div>Please correct your details below and send them again.</div>
        </div>
    @else
        <div class="alert alert-light-warning text-dark mt-3" role="alert">
            <strong>Your request is waiting for approval.</strong>
            <div>Holiday Kart is checking your details. You can start booking once they are approved.</div>
        </div>
    @endif

    <details @if ($rejected || $errors->any()) open @endif>
        <summary class="mb-3">{{ $rejected ? 'Correct and send again' : 'Change my details or documents' }}</summary>
        <form class="theme-form" method="POST" action="{{ route('agent.status.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <h6 class="mb-3">Business details</h6>
            <div class="row g-3">
                @include('agent::partials.business-fields', ['locked' => false])
            </div>
            <h6 class="mt-4 mb-3">Documents</h6>
            <div class="row g-3">
                @include('agent::partials.document-fields', ['onFile' => $vendor->documentTypesOnFile(), 'mandatory' => true])
            </div>
            <h6 class="mt-4 mb-3">Address</h6>
            <div class="row g-3">
                @include('agent::partials.address-fields')
            </div>
            <button class="btn btn-primary w-100 mt-4" type="submit">Send for approval</button>
        </form>
    </details>
@endif

<form method="POST" action="{{ route('agent.logout') }}" class="text-center mt-4">
    @csrf
    <button type="submit" class="btn btn-outline-primary btn-sm">Log out</button>
</form>
@endsection
