@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard Overview')

@section('content')
<div class="row">
    <!-- Stat Card 1 -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-primary mb-4">
            <div class="stats-icon"><i class="bi bi-geo-alt"></i></div>
            <span class="small uppercase opacity-75">Destinations</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['destinations'] }}</h3>
        </div>
    </div>
    <!-- Stat Card 2 -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-success mb-4">
            <div class="stats-icon"><i class="bi bi-buildings"></i></div>
            <span class="small uppercase opacity-75">Hotels</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['hotels'] }}</h3>
        </div>
    </div>
    <!-- Stat Card 3 -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-info mb-4">
            <div class="stats-icon"><i class="bi bi-journal-bookmark"></i></div>
            <span class="small uppercase opacity-75">Packages</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['packages'] }}</h3>
        </div>
    </div>
    <!-- Stat Card 4 -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-warning mb-4">
            <div class="stats-icon"><i class="bi bi-calendar-check"></i></div>
            <span class="small uppercase opacity-75">Tour Bookings</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['bookings'] }}</h3>
        </div>
    </div>
    <!-- Stat Card — Transfer Bookings -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card stats-transfer mb-4" style="background: linear-gradient(135deg, #0d6efd, #0a58ca);">
            <div class="stats-icon"><i class="bi bi-car-front"></i></div>
            <span class="small uppercase opacity-75">Transfer Bookings</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['transfer_bookings'] }}</h3>
            @if($stats['transfer_pending'] > 0)
                <span class="small opacity-75">{{ $stats['transfer_pending'] }} pending</span>
            @endif
        </div>
    </div>
    <!-- Stat Card 5 -->
    @if($revenue !== null)
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-danger mb-4">
            <div class="stats-icon"><i class="bi bi-cash-stack"></i></div>
            <span class="small uppercase opacity-75">Revenue</span>
            @forelse($revenue as $line)
                <h3 class="mb-0 mt-1 fw-bold {{ count($revenue) > 1 ? 'fs-5' : '' }}">{{ $line }}</h3>
            @empty
                <h3 class="mb-0 mt-1 fw-bold">₹0</h3>
            @endforelse
        </div>
    </div>
    @endif
    <!-- Stat Card 6 -->
    <div class="col-md-4 col-lg-2">
        <div class="stats-card bg-secondary mb-4">
            <div class="stats-icon"><i class="bi bi-chat-left-dots"></i></div>
            <span class="small uppercase opacity-75">Inquiries</span>
            <h3 class="mb-0 mt-1 fw-bold">{{ $stats['inquiries'] }}</h3>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Recent Bookings Table -->
    @if($recentBookings !== null)
    <div class="col-lg-8">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Bookings</span>
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-primary btn-sm rounded-pill">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Booking ID</th>
                                <th>Customer</th>
                                <th>Package</th>
                                <th>Travel Date</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentBookings as $booking)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $booking->booking_id }}</td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold">{{ $booking->customer_name }}</span>
                                            <span class="text-muted small">{{ $booking->phone }}</span>
                                        </div>
                                    </td>
                                    <td>{{ $booking->package->title ?? 'N/A' }}</td>
                                    <td>{{ $booking->travel_date->format('d/m/Y') }}</td>
                                    <td class="fw-semibold">{{ \Modules\Admin\Support\BookingCurrency::of($booking)->format($booking->total_amount) }}</td>
                                    <td>
                                        <span class="badge py-1.5 px-3 rounded-pill badge-{{ strtolower($booking->booking_status) }}">
                                            {{ $booking->booking_status }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('admin.bookings.show', $booking->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle"><i class="bi bi-eye"></i></a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No recent bookings found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @endif

    <!-- Recent Inquiries -->
    @if($recentInquiries !== null)
    <div class="col-lg-4">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Inquiries</span>
                <a href="{{ route('admin.inquiries.index') }}" class="btn btn-outline-primary btn-sm rounded-pill">Manage</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @forelse($recentInquiries as $inquiry)
                        <a href="{{ route('admin.inquiries.show', $inquiry->id) }}" class="list-group-item list-group-item-action p-3 border-0 border-bottom">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <h6 class="mb-0 fw-semibold">{{ $inquiry->name }}</h6>
                                <small class="text-muted">{{ $inquiry->created_at->diffForHumans() }}</small>
                            </div>
                            <p class="mb-1 text-muted small text-truncate">{{ $inquiry->message }}</p>
                            <span class="badge rounded-pill {{ $inquiry->status === 'unread' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} small">
                                {{ ucfirst($inquiry->status) }}
                            </span>
                        </a>
                    @empty
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-chat-left-text fs-2 d-block mb-2"></i>
                            No recent inquiries.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

@if($recentTransferBookings !== null)
<div class="row mt-4">
    <div class="col-12">
        <div class="card card-custom">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Transfer Bookings</span>
                <a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-primary btn-sm rounded-pill">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Reference</th>
                                <th>Customer</th>
                                <th>Route / Trip</th>
                                <th>Travel Date</th>
                                <th>Passengers</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTransferBookings as $transfer)
                                <tr>
                                    <td class="ps-4 fw-semibold">{{ $transfer->booking_ref }}</td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-semibold">{{ $transfer->customer_name }}</span>
                                            <span class="text-muted small">{{ $transfer->customer_phone }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($transfer->transferRoute)
                                            {{ $transfer->transferRoute->title }}
                                        @else
                                            {{ $transfer->pickupLabel() }} → {{ $transfer->dropoffLabel() }}
                                        @endif
                                    </td>
                                    <td>{{ $transfer->travel_date->format('d/m/Y') }}</td>
                                    <td>{{ $transfer->passengers }}</td>
                                    <td class="fw-semibold">{{ \Modules\Admin\Support\BookingCurrency::of($transfer)->format($transfer->quoted_price) }}</td>
                                    <td>
                                        <span class="badge py-1.5 px-3 rounded-pill bg-light text-dark border">
                                            {{ ucfirst($transfer->status ?? 'pending') }}
                                        </span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('admin.transfer-bookings.show', $transfer) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="View">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">No transfer bookings yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection
