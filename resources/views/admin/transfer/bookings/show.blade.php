@extends('layouts.admin')
@section('page-title', 'Transfer #' . $booking->booking_ref)

@section('styles')
<style>
.admin-transfer-show-layout {
    align-items: flex-start;
}
.admin-transfer-sidebar-col {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.admin-transfer-sidebar-col::-webkit-scrollbar {
    width: 6px;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-track {
    background: transparent;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-thumb {
    background: rgba(1, 47, 99, 0.18);
    border-radius: 3px;
}
.admin-transfer-sidebar-col::-webkit-scrollbar-thumb:hover {
    background: rgba(1, 47, 99, 0.3);
}

/* Keep the right sidebar visible on desktop; scroll inside it when tall */
@media (min-width: 992px) {
    .admin-transfer-sidebar-col {
        position: sticky;
        top: 96px; /* below the admin top navbar */
        max-height: calc(100vh - 120px);
        overflow-y: auto;
        padding-bottom: 12px;
    }
}
.transfer-air-ticket-card .card-body {
    padding: 16px;
}
.transfer-air-ticket-card__preview {
    background: #f8f9fb;
    border: 1px solid #e9ecef;
    border-radius: 10px;
    padding: 12px;
    text-align: center;
}
.transfer-air-ticket-card__img {
    width: 100%;
    max-height: 320px;
    object-fit: contain;
    border-radius: 8px;
    background: #fff;
    border: 1px solid #dee2e6;
    display: block;
    margin: 0 auto;
}
.transfer-air-ticket-card__pdf {
    width: 100%;
    height: 280px;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: #fff;
}
.transfer-trip-details p:last-child {
    margin-bottom: 0;
}
@media (max-width: 991px) {
    .admin-transfer-sidebar-col {
        margin-top: 0;
        position: static;
        max-height: none;
        overflow: visible;
    }
}
</style>
@endsection

@section('content')
@include('admin.transfer._nav')
<div class="row admin-transfer-show-layout g-4">
    <div class="col-lg-8">
        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>Trip</span>
                <span class="badge bg-light text-dark border">#{{ $booking->booking_ref }}</span>
            </div>
            <div class="card-body transfer-trip-details">
                <div class="row g-3">
                    <!-- Route & Locations -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>Route Details</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Route</small>
                                <strong>{{ $booking->transferRoute ? $booking->transferRoute->title : 'Custom' }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Pickup</small>
                                <strong>{{ $booking->pickupLabel() }}</strong>
                            </div>
                            <div>
                                <small class="text-muted d-block">Drop-off</small>
                                <strong>{{ $booking->dropoffLabel() }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Date & Time -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event text-primary me-2"></i>Schedule</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Travel Date</small>
                                <strong>{{ $booking->travel_date->format('d/m/Y') }}</strong>
                            </div>
                            @if($booking->transferRoute?->category === 'intercity')
                            <div class="mb-2">
                                <small class="text-muted d-block">Time Slot</small>
                                <strong>{{ $booking->pickup_time ?: '—' }}</strong>
                            </div>
                            @else
                            <div class="mb-2">
                                <small class="text-muted d-block">Pickup Time</small>
                                <strong>{{ $booking->pickup_time ?: '—' }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Flight</small>
                                <strong>{{ $booking->flight_number ?: '—' }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Passengers & Transport -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i>Passengers & Transport</h6>
                            <div class="mb-2">
                                <small class="text-muted d-block">Passengers</small>
                                <strong>{{ $booking->passengersLabel() }}</strong>
                            </div>
                            <div class="mb-2">
                                <small class="text-muted d-block">Transport Selection</small>
                                <strong>{{ $booking->vehiclesSelectionLabel() }}</strong>
                            </div>
                            @if($booking->vehicle)
                            <div class="mb-2">
                                <small class="text-muted d-block">Primary Vehicle Record</small>
                                <strong>{{ $booking->vehicle->name }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Pricing & Payment -->
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded h-100">
                            <h6 class="fw-bold mb-3"><i class="bi bi-credit-card text-primary me-2"></i>Payment Details</h6>
                            
                            <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                <span class="text-muted">Quoted Price</span>
                                <strong>{{ $money->format($money->total) }}</strong>
                            </div>
                            
                            @if(($booking->tax_amount ?? 0) > 0)
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">Subtotal</span>
                                <strong>{{ $money->format($money->subtotal) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                                <span class="text-muted">Tax</span>
                                <strong>{{ $money->format($money->tax) }}</strong>
                            </div>
                            @endif

                            @unless($money->isInr())
                                @include('admin.partials.inr-equivalent')
                            @endunless

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="text-muted">Status</span>
                                <span class="badge {{ strtolower($booking->payment_status) === 'paid' ? 'bg-success' : 'bg-warning text-dark' }} px-2 py-1">{{ $booking->payment_status ?? 'Pending' }}</span>
                            </div>
                            
                            @if($booking->payment_method)
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-muted">Method</span>
                                <strong class="text-dark">{{ $booking->payment_method }}</strong>
                            </div>
                            @endif
                            
                            @if($booking->payment_transaction_id)
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="text-muted flex-shrink-0 me-3">Txn ID</span>
                                <strong class="text-dark text-end" style="word-break: break-all;">{{ $booking->payment_transaction_id }}</strong>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($booking->notes)
                <div class="mt-4 p-3 bg-warning-subtle rounded border border-warning-subtle text-dark">
                    <strong><i class="bi bi-journal-text me-2"></i>Notes</strong><br>
                    {!! nl2br(e($booking->notes)) !!}
                </div>
                @endif
            </div>
        </div>

        <div class="card card-custom">
            <div class="card-header">Customer</div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width:48px;height:48px;font-size:1.5rem;">
                        <i class="bi bi-person"></i>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold fs-5">{{ $booking->customer_name }}</h6>
                        <div class="text-muted small"><i class="bi bi-envelope me-1"></i>{{ $booking->customer_email }}</div>
                    </div>
                </div>
                <div class="p-3 bg-light rounded mb-3 border">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted d-block mb-1">WhatsApp / Phone</small>
                            <strong class="fs-6">{{ $booking->customer_phone ?: '—' }}</strong>
                        </div>
                        <i class="bi bi-whatsapp text-success fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 admin-transfer-sidebar-col">
        <div class="card card-custom">
            <div class="card-header">Booking &amp; Assignment</div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted d-block">B2B Vendor</small>
                    <strong>{{ $booking->b2bVendor->business_name ?? 'B2C' }}</strong>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block">Booking Status</small>
                    <strong>{{ ['pending' => 'Pending', 'assigned' => 'Assigned to Vendor', 'vendor_confirmed' => 'Vendor Confirmed', 'confirmed' => 'Admin Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$booking->status] ?? ucfirst((string) $booking->status) }}</strong>
                </div>
                <div>
                    <small class="text-muted d-block">Assigned Supplier</small>
                    <strong>{{ $booking->vendor->name ?? 'Unassigned' }}</strong>
                </div>
            </div>
        </div>

        @include('admin.partials.driver-details')
        @include('admin.partials.price-converter', ['title' => 'Payment in other currencies', 'selected' => 'INR'])
        @include('admin.partials.booking-documents')
    </div>
</div>
<a href="{{ route('admin.transfer-bookings.index') }}" class="btn btn-light mt-3">← Back</a>
@endsection
