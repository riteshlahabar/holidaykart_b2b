@extends('agent::emails.layout')
@section('button', 'Open the request')
@section('body')
<h2 style="margin-top:0;">Vendor request to check</h2>
<p>{{ $vendor->business_name }} ({{ $vendor->city }}, {{ $vendor->state }}) has sent details for approval.</p>
<p>Contact person: {{ $vendor->name }}</p>
@endsection
