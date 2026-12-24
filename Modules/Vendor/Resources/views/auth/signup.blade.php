@extends('agent::layouts.guest')
@section('title', 'Vendor Sign Up')
@section('card-width', '860px')

@section('content')
<form class="theme-form" method="POST" action="{{ route('agent.register.submit') }}" enctype="multipart/form-data">
    @csrf
    <h4>Vendor sign up</h4>
    <p>Holiday Kart checks your details before you can start booking. Fields marked <span class="text-danger">*</span> are required.</p>

    <h6 class="mt-4 mb-3">Business details</h6>
    <div class="row g-3">
        @include('agent::partials.business-fields', ['vendor' => null, 'locked' => false])
        <x-agent::field name="password" label="Password" type="password" autocomplete="new-password" help="At least 8 characters with letters and numbers" required />
        <x-agent::field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
    </div>

    <h6 class="mt-4 mb-3">Documents</h6>
    <div class="row g-3">
        @include('agent::partials.document-fields', ['onFile' => [], 'mandatory' => true])
    </div>

    <h6 class="mt-4 mb-3">Address</h6>
    <div class="row g-3">
        @include('agent::partials.address-fields', ['vendor' => null])
    </div>

    <button class="btn btn-primary w-100 mt-4" type="submit">Sign up</button>
    <p class="mt-4 mb-0 text-center">Already a vendor? <a class="ms-1" href="{{ route('agent.login') }}">Log in</a></p>
</form>
@endsection
