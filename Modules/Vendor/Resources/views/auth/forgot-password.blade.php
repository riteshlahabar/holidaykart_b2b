@extends('agent::layouts.guest')
@section('title', 'Forgot Password')

@section('content')
<form class="theme-form" method="POST" action="{{ route('agent.password.email') }}">
    @csrf
    <h4>Forgot password</h4>
    <p>Enter your registered email. We will send a link to set a new password.</p>
    <div class="row g-3">
        <x-agent::field name="email" label="Email" type="email" col="col-12" autocomplete="username" required />
    </div>
    <button class="btn btn-primary w-100 mt-3" type="submit">Send link</button>
    <p class="mt-4 mb-0 text-center"><a href="{{ route('agent.login') }}">Back to login</a></p>
</form>
@endsection
