@extends('agent::layouts.panel')

@section('title', 'Dashboard')

@section('content')
<div class="row">
    @include('booking::panel.partials.stat', ['width' => 3, 'label' => 'Package Bookings', 'value' => $counts['package'], 'icon' => 'calendar', 'colour' => 'primary'])
    @include('booking::panel.partials.stat', ['width' => 3, 'label' => 'Transfer Bookings', 'value' => $counts['transfer'], 'icon' => 'truck', 'colour' => 'info'])
    @include('booking::panel.partials.stat', ['width' => 3, 'label' => 'Pending', 'value' => $counts['pending'], 'icon' => 'clock', 'colour' => 'warning'])
    @include('booking::panel.partials.stat', ['width' => 3, 'label' => 'Inquiries', 'value' => $inquiryCount, 'icon' => 'message-square', 'colour' => 'success'])
</div>
<div class="row">
    <div class="col-xl-9">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Bookings</h5>
                <a href="{{ route('agent.bookings.index') }}" class="btn btn-primary btn-sm">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-primary">
                            <tr>
                                <th scope="col">Booking ID</th><th scope="col">Type</th><th scope="col">Customer</th>
                                <th scope="col">Package / Route</th><th scope="col">Travel date</th><th scope="col">Booked on</th>
                                <th scope="col">Status</th><th scope="col">Payment</th>
                                <th scope="col" class="text-end">Total</th><th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentBookings as $booking)
                                @include('booking::panel.partials.booking-row')
                            @empty
                                <tr><td colspan="10" class="text-center text-muted py-5">No bookings yet. <a href="{{ route('home') }}">Make the first booking</a></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3">@include('booking::panel.partials.sales')</div>
</div>
@endsection
