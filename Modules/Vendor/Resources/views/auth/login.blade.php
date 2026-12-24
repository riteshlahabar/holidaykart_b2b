@extends('agent::layouts.guest')
@section('title', 'Vendor Login')

@section('content')
<form class="theme-form" method="POST" action="{{ route('agent.login.submit') }}">
    @csrf
    <h4>Vendor login</h4>
    <p>Enter your email and password to log in</p>
    <div class="row g-3">
        <x-agent::field name="email" label="Email" type="email" col="col-12" autocomplete="username" required autofocus />
        <x-agent::field name="password" label="Password" type="password" col="col-12" autocomplete="current-password" required />
    </div>
    <div class="text-end mt-2"><a href="{{ route('agent.password.request') }}">Forgot password?</a></div>
    <button class="btn btn-primary w-100 mt-3" type="submit">Log in</button>
    <p class="mt-4 mb-0 text-center">New vendor? <a class="ms-1" href="{{ route('agent.register') }}">Sign up</a></p>
</form>
@endsection
