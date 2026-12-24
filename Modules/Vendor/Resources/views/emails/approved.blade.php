@extends('agent::emails.layout')
@section('button', 'Log in')
@section('body')
<h2 style="margin-top:0;">Your account is approved</h2>
<p>Dear {{ $vendor->name }},</p>
<p>{{ $vendor->business_name }} is now approved. You can log in and start booking for your customers.</p>
@endsection
