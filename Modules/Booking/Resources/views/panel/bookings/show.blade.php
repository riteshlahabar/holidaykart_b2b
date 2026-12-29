@extends('agent::layouts.panel')

@section('title', 'Booking '.$booking->reference())

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-light" href="{{ route('agent.bookings.index') }}">Back to list</a>
    @if($booking->voucherUrl())
        <a class="btn btn-primary" href="{{ $booking->voucherUrl() }}"><i class="fa fa-suitcase me-1"></i> Download Voucher</a>
        <a class="btn btn-primary" href="{{ $booking->pdfUrl() }}" target="_blank" rel="noopener"><i class="fa fa-file-pdf me-1"></i> Download Invoice</a>
    @elseif($booking->hasPdf())
        <a class="btn btn-primary" href="{{ $booking->pdfUrl() }}" target="_blank" rel="noopener"><i class="fa fa-file-pdf me-1"></i> Booking PDF</a>
    @endif
    @if($booking->canBeCancelled())
        <form class="ms-auto" method="POST" action="{{ route('agent.bookings.cancel', $booking->routeParameters()) }}" onsubmit="return confirm('Cancel this booking? You cannot undo this.');">
            @csrf
            @method('PATCH')
            <button class="btn btn-outline-danger" type="submit">Cancel Booking</button>
        </form>
    @endif
</div>
<div class="row">
    <div class="col-xl-8">
        @include('booking::panel.bookings.partials.trip')
        @include('booking::panel.bookings.partials.customer')
        @include('booking::panel.bookings.partials.driver')
    </div>
    <div class="col-xl-4">
        @include('booking::panel.bookings.partials.payment')
        @include('booking::panel.bookings.partials.documents')
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Action Log</h5></div>
            <div class="card-body">
                <p class="mb-2">Created: <strong>{{ $booking->bookedAt()?->format('d/m/Y H:i') }}</strong></p>
                <p class="mb-0">Last updated: <strong>{{ $booking->updatedAt()?->format('d/m/Y H:i') }}</strong></p>
            </div>
        </div>
    </div>
</div>
@endsection
