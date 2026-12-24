@extends('layouts.admin')
@section('page-title', 'Transfer Bookings')
@section('content')
@include('admin.transfer._nav')
<div class="card card-custom mb-4">
    <div class="card-body">
        <form action="{{ route('admin.transfer-bookings.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search Customer</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" maxlength="100" placeholder="Name, phone, email or reference">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Booking Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach(['pending' => 'Pending', 'assigned' => 'Assigned to Vendor', 'vendor_confirmed' => 'Vendor Confirmed', 'confirmed' => 'Admin Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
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
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-light btn-sm"><i class="bi bi-x-circle"></i></a>
            </div>
        </form>
    </div>
</div>
<div class="card card-custom">
    <div class="card-header">
        <span>Transfer requests</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th class="ps-4">Ref</th><th>Route</th><th>Date</th><th>Pax</th><th>Vehicle</th><th>Customer</th><th>B2B Vendor</th><th>Price</th><th>Status</th><th class="pe-4">Actions</th></tr></thead>
            <tbody>
                @forelse($bookings as $b)
                <tr>
                    <td class="ps-4"><code>{{ $b->booking_ref }}</code></td>
                    <td><small>{{ $b->pickupLabel() }} → {{ $b->dropoffLabel() }}</small></td>
                    <td>{{ $b->travel_date->format('d/m/Y') }}</td>
                    <td>{{ $b->passengers }}</td>
                    <td>{{ $b->vehicle?->name ?? '—' }}</td>
                    <td>{{ $b->customer_name }}<br><small class="text-muted">{{ $b->customer_phone }}</small></td>
                    <td>{{ $b->b2bVendor->business_name ?? 'B2C' }}</td>
                    <td class="text-nowrap">{{ \Modules\Admin\Support\BookingCurrency::of($b)->format($b->quoted_price) }}</td>
                    <td><span class="badge badge-{{ $b->status }}">{{ ucfirst(str_replace('_', ' ', $b->status)) }}</span></td>
                    <td class="pe-4"><a href="{{ route('admin.transfer-bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-4 text-muted">No transfer bookings found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($bookings->hasPages())<div class="card-footer">{{ $bookings->links() }}</div>@endif
</div>
@endsection
