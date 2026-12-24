@extends('layouts.frontend')

@section('title', $result->resultHeading())

@section('content')
<div class="container py-5 mb-100">
    <div class="row justify-content-center">
        <div class="col-lg-8 text-center">
            <div class="mb-4"><i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i></div>
            <h2>{{ $result->resultHeading() }}</h2>
            <p class="text-muted">{{ $result->resultNote() }}</p>
            <p class="text-muted">Reference: <strong>{{ $booking->booking_ref }}</strong></p>
            <p>Transfer from <strong>{{ $booking->pickupLabel() }}</strong> to <strong>{{ $booking->dropoffLabel() }}</strong> on {{ $booking->travel_date->format('d/m/Y') }} for {{ $booking->passengersLabel() }}.</p>
            <p>Transport: <strong>{{ $booking->vehiclesSelectionLabel() }}</strong></p>
            @if($booking->payment_status)
            <div class="alert alert-info mt-3 text-start">
                <p class="mb-1"><strong>Payment Status:</strong> <span class="badge {{ strtolower($booking->payment_status) === 'paid' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $booking->payment_status }}</span></p>
                <p class="mb-1"><strong>Payment Method:</strong> {{ $booking->payment_method ?: 'N/A' }}</p>
                @if($booking->payment_transaction_id)
                <p class="mb-0"><strong>Transaction ID:</strong> {{ $booking->payment_transaction_id }}</p>
                @endif
            </div>
            @endif
            <div class="mt-4">@include('frontend.partials.booking-result-actions')</div>
        </div>
    </div>
</div>
@endsection
