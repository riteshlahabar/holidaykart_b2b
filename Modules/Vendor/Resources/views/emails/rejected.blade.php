@extends('agent::emails.layout')
@section('button', 'Log in and correct')
@section('body')
<h2 style="margin-top:0;">Your request needs a correction</h2>
<p>Dear {{ $vendor->name }},</p>
<p>We could not approve {{ $vendor->business_name }} yet.</p>
<p><strong>Reason:</strong> {{ $vendor->rejection_reason }}</p>
<p>Please log in, correct your details and send them again.</p>
@endsection
