@extends('layouts.vendor')
@section('page-title', 'My Assigned Activity Bookings')

@section('content')
<div class="card card-custom">
    <div class="card-header">Assigned Activity Bookings</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Package Details</th>
                        <th>Travel Date</th>
                        <th>Persons</th>
                        <th>Customer Details</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    <tr>
                        <td>
                            <span class="badge bg-light text-dark border">#{{ $booking->booking_id }}</span>
                        </td>
                        <td>
                            @if($booking->package)
                                <strong>{{ $booking->package->title }}</strong>
                            @else
                                <strong class="text-danger">N/A</strong>
                            @endif
                        </td>
                        <td>{{ $booking->travel_date->format('d/m/Y') }}</td>
                        <td>{{ $booking->persons }}</td>
                        <td>
                            <strong>{{ $booking->customer_name }}</strong>
                            <div class="text-muted small">
                                <div><i class="bi bi-envelope me-1"></i>{{ $booking->email ?: '—' }}</div>
                                <div><i class="bi bi-telephone me-1"></i>{{ $booking->phone }}</div>
                            </div>
                        </td>
                        <td>{{ \App\Support\ExchangeRateService::symbol(\App\Support\CurrencyFormatter::codeForBooking($booking)) }}{{ number_format($booking->total_amount, 0) }}</td>
                        <td>
                            @if(strtolower($booking->booking_status) === 'pending')
                                <span class="badge badge-pending">Pending</span>
                            @elseif(strtolower($booking->booking_status) === 'confirmed')
                                <span class="badge badge-confirmed">Confirmed</span>
                            @elseif(strtolower($booking->booking_status) === 'completed')
                                <span class="badge badge-completed">Completed</span>
                            @elseif(strtolower($booking->booking_status) === 'cancelled')
                                <span class="badge badge-cancelled">Cancelled</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($booking->booking_status) }}</span>
                            @endif
                        </td>
                        <td>
                            @if(strtolower($booking->booking_status) === 'pending')
                                <div class="d-flex gap-2">
                                    <form action="{{ route('vendor.bookings.package.accept', $booking) }}" method="POST" onsubmit="return confirm('Accept this booking assignment?')">
                                        @csrf
                                        <button class="btn btn-sm btn-success">
                                            <i class="bi bi-check-circle me-1"></i> Accept
                                        </button>
                                    </form>
                                    <form action="{{ route('vendor.bookings.package.reject', $booking) }}" method="POST" onsubmit="return confirm('Reject this booking assignment?')">
                                        @csrf
                                        <button class="btn btn-sm btn-danger">
                                            <i class="bi bi-x-circle me-1"></i> Reject
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted small">No action required</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No package bookings assigned to you.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $bookings->links() }}
        </div>
    </div>
</div>
@endsection
