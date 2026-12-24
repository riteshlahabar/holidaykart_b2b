@extends('agent::emails.layout')
@section('button', 'Set password')
@section('body')
<h2 style="margin-top:0;">Set your password</h2>
<p>Dear {{ $vendor->name }},</p>
<p>Use the button below to set the password of your Holiday Kart vendor account. The link works for {{ config('auth.passwords.agents.expire') }} minutes.</p>
<p>If it has expired, choose "Forgot password" on the login page to get a new one. If you did not expect this email, ignore it.</p>
@endsection
