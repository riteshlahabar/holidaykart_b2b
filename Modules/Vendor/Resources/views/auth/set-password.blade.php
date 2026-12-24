@extends('agent::layouts.guest')
@section('title', 'Set Password')

@section('content')
<form class="theme-form" method="POST" action="{{ route('agent.password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h4>Set your password</h4>
    <p>Use at least 8 characters with letters and numbers.</p>
    <div class="row g-3">
        <x-agent::field name="email" label="Email" type="email" col="col-12" :value="$email" autocomplete="username" required />
        <x-agent::field name="password" label="New password" type="password" col="col-12" autocomplete="new-password" required />
        <x-agent::field name="password_confirmation" label="Confirm password" type="password" col="col-12" autocomplete="new-password" required />
    </div>
    <button class="btn btn-primary w-100 mt-3" type="submit">Save password</button>
</form>
@endsection
