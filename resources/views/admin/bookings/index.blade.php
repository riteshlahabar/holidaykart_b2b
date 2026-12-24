@extends('layouts.admin')

@section('title', 'Bookings')
@section('page-title', 'Manage Activity Bookings')

@section('content')
<!-- Filter bar -->
<div class="card card-custom mb-4">
    <div class="card-body">
        <form action="{{ route('admin.bookings.index') }}" method="GET" class="row g-3 align-items-end">
            <!-- Search -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search Customer</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Name, phone, or email">
            </div>
            
            <!-- Package -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Travel Package</label>
                <select name="package_id" class="form-select form-select-sm">
                    <option value="">All Packages</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" {{ request('package_id') == $pkg->id ? 'selected' : '' }}>{{ $pkg->title }}</option>
                    @endforeach
                </select>
            </div>
            
            <!-- Status -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Booking Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
            
            <!-- B2B vendor -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">B2B Vendor</label>
                <select name="b2b_vendor" class="form-select form-select-sm">
                    <option value="">All Vendors</option>
                    <option value="b2c" @selected(request('b2b_vendor') === 'b2c')>B2C</option>
                    @foreach($agents as $agentId => $agentName)
                        <option value="{{ $agentId }}" @selected((string) request('b2b_vendor') === (string) $agentId)>{{ $agentName }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Actions -->
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-light btn-sm"><i class="bi bi-x-circle"></i></a>
                <a href="{{ route('admin.bookings.export', request()->query()) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Export</a>
            </div>
        </form>
    </div>
</div>

<!-- Bookings Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Booking ID</th>
                        <th>Customer</th>
                        <th>Contact Details</th>
                        <th>B2B Vendor</th>
                        <th>Package</th>
                        <th>Travel Date</th>
                        <th>People</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $booking->booking_id }}</td>
                            <td>{{ $booking->customer_name }}</td>
                            <td>
                                <div class="d-flex flex-column small">
                                    <span><i class="bi bi-envelope me-1"></i> {{ $booking->email ?: '—' }}</span>
                                    <span><i class="bi bi-telephone me-1"></i> {{ $booking->phone }}</span>
                                </div>
                            </td>
                            <td>{{ $booking->b2bVendor->business_name ?? 'B2C' }}</td>
                            <td>{{ $booking->package->title ?? 'N/A' }}</td>
                            <td>{{ $booking->travel_date->format('d/m/Y') }}</td>
                            <td>{{ $booking->persons }} {{ $booking->persons == 1 ? 'guest' : 'guests' }}</td>
                            <td class="fw-semibold">{{ \Modules\Admin\Support\BookingCurrency::of($booking)->format($booking->total_amount) }}</td>
                            <td>
                                <span class="badge py-1.5 px-3 rounded-pill badge-{{ strtolower($booking->booking_status) }}">
                                    {{ ucfirst($booking->booking_status) }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.bookings.show', $booking->id) }}" class="btn btn-outline-secondary btn-sm rounded-circle" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-check fs-1 d-block mb-2"></i>
                                No bookings found matching the filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="p-3">
            {{ $bookings->links() }}
        </div>
    </div>
</div>
@endsection
