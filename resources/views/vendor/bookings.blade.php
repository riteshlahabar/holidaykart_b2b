@extends('layouts.vendor')
@section('page-title', 'My Assigned Bookings')

@section('content')
<div class="card card-custom">
    <div class="card-header">Assigned Bookings</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Ref</th>
                        <th>Trip Details</th>
                        <th>Date &amp; Time</th>
                        <th>Passengers</th>
                        <th>Customer</th>
                        <th>Quoted Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                    <tr>
                        <td>
                            <span class="badge bg-light text-dark border">#{{ $booking->booking_ref }}</span>
                        </td>
                        <td>
                            @if($booking->transferRoute)
                                <strong>{{ $booking->transferRoute->title }}</strong>
                            @else
                                <strong>Custom Route</strong>
                            @endif
                            <div class="text-muted small">
                                Pickup: {{ $booking->pickupLabel() }}<br>
                                Drop: {{ $booking->dropoffLabel() }}
                            </div>
                        </td>
                        <td>
                            {{ $booking->travel_date->format('d/m/Y') }}
                            @if($booking->pickup_time)
                                <div class="text-muted small"><i class="bi bi-clock me-1"></i>{{ $booking->pickup_time }}</div>
                            @endif
                        </td>
                        <td>{{ $booking->passengers }}</td>
                        <td>
                            <strong>{{ $booking->customer_name }}</strong>
                            <div class="text-muted small">
                                <i class="bi bi-whatsapp me-1"></i>{{ $booking->customer_phone }}
                            </div>
                        </td>
                        <td>{{ $booking->currencySymbol() }}{{ number_format($booking->quoted_price, 0) }}</td>
                        <td>
                            @if($booking->status === 'assigned')
                                <span class="badge badge-assigned">Assigned</span>
                            @elseif($booking->status === 'vendor_confirmed')
                                <span class="badge badge-vendor-confirmed">Vendor Confirmed</span>
                            @elseif($booking->status === 'confirmed')
                                <span class="badge badge-confirmed">Confirmed by Admin</span>
                            @elseif($booking->status === 'completed')
                                <span class="badge badge-completed">Completed</span>
                            @elseif($booking->status === 'cancelled')
                                <span class="badge badge-cancelled">Cancelled</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($booking->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($booking->status === 'assigned')
                                <div class="d-flex gap-2">
                                    <form action="{{ route('vendor.bookings.accept', $booking) }}" method="POST" onsubmit="return confirm('Accept this booking assignment?')">
                                        @csrf
                                        <button class="btn btn-sm btn-success">
                                            <i class="bi bi-check-circle me-1"></i> Accept
                                        </button>
                                    </form>
                                    <form action="{{ route('vendor.bookings.reject', $booking) }}" method="POST" onsubmit="return confirm('Reject this booking assignment?')">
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
                        <td colspan="8" class="text-center text-muted py-4">No bookings assigned to you.</td>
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
