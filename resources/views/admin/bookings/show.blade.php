@extends('layouts.admin')

@section('title', 'Booking Details')
@section('page-title', 'Booking #' . $booking->booking_id)

@section('styles')
<style>
    /* Scoped design system — reuses the admin's navy accent (#012f63); no second accent. */
    .booking-page {
        --hk-navy: #012f63;
        --hk-navy-soft: #eaf1fa;
        --hk-line: #edf2f9;
        --hk-ink: #2b303a;
        --hk-muted: #7c8ba1;
    }
    .booking-page .num { font-variant-numeric: tabular-nums; }

    /* Glanceable summary strip */
    .booking-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1px;
        background: var(--hk-line);
        border: 1px solid var(--hk-line);
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 1.25rem;
        box-shadow: 0 6px 18px rgba(1, 47, 99, .04);
    }
    .booking-summary__item { background: #fff; padding: .85rem 1.1rem; }
    .booking-summary__label {
        font-size: .66rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        font-weight: 600;
        color: var(--hk-muted);
        margin-bottom: .2rem;
    }
    .booking-summary__value {
        font-weight: 700;
        color: var(--hk-ink);
        font-size: .95rem;
        line-height: 1.25;
    }
    .booking-summary__value.total { color: var(--hk-navy); }

    /* Grouped form sections */
    .booking-section {
        position: relative;
        border: 1px solid #eef0f4;
        border-radius: 12px;
        padding: 1.15rem 1.25rem 1.25rem;
        margin-bottom: 1.1rem;
        background: #fff;
        transition: box-shadow .2s ease, border-color .2s ease;
    }
    .booking-section:hover {
        border-color: #dbe4f0;
        box-shadow: 0 8px 22px rgba(1, 47, 99, .05);
    }
    .booking-section-title {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        font-weight: 700;
        color: var(--hk-navy);
        margin-bottom: .9rem;
        display: flex;
        align-items: center;
        gap: .45rem;
    }
    .booking-section-title i { font-size: 1rem; }

    .driver-status-pill {
        font-size: .72rem;
        font-weight: 600;
        padding: .3rem .7rem;
        border-radius: 999px;
    }

    /* Tactile buttons */
    .booking-page .btn { transition: transform .12s ease, box-shadow .2s ease, background-color .15s ease, border-color .15s ease; }
    .booking-page .btn:hover { box-shadow: 0 6px 14px rgba(1, 47, 99, .12); }
    .booking-page .btn:active { transform: translateY(1px); box-shadow: none; }
    .booking-page .btn-success {
        --bs-btn-bg: #1a7f47; --bs-btn-border-color: #1a7f47;
        --bs-btn-hover-bg: #166a3b; --bs-btn-hover-border-color: #166a3b;
        --bs-btn-active-bg: #135c33; --bs-btn-active-border-color: #135c33;
    }

    /* Sticky insight column on wide screens */
    @media (min-width: 992px) {
        .booking-sidebar {
            position: sticky;
            top: 20px;
            max-height: calc(100vh - 40px);
            overflow-y: auto;
            padding-bottom: 12px;
        }
    }

    .booking-sidebar {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .booking-doc-preview {
        background: #f8f9fb;
        border: 1px solid #e9ecef;
        border-radius: 10px;
        padding: 10px;
        text-align: center;
    }
    .booking-doc-preview__img {
        width: 100%;
        max-height: 220px;
        object-fit: contain;
        border-radius: 8px;
        background: #fff;
        border: 1px solid #dee2e6;
        display: block;
        margin: 0 auto;
    }
    .booking-doc-preview__pdf {
        width: 100%;
        height: 220px;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        background: #fff;
    }
</style>
@endsection

@section('content')
<div class="row g-4 booking-page">
    <div class="col-lg-8">
        {{-- Glanceable booking summary --}}
        <div class="booking-summary">
            <div class="booking-summary__item">
                <div class="booking-summary__label">Customer</div>
                <div class="booking-summary__value">{{ $booking->customer_name }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Travel Date</div>
                <div class="booking-summary__value num">{{ $booking->travel_date->format('d/m/Y') }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Guests</div>
                <div class="booking-summary__value num">{{ $booking->persons }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Total</div>
                <div class="booking-summary__value total num">{{ $money->format($money->total) }}</div>
            </div>
            <div class="booking-summary__item">
                <div class="booking-summary__label">Payment</div>
                <div class="booking-summary__value">{{ $booking->payment_status }}</div>
            </div>
        </div>

        <div class="card card-custom mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-text me-1"></i> Booking Details</span>
                <span class="badge py-1.5 px-3 rounded-pill badge-{{ strtolower($booking->booking_status) }}">
                    {{ $booking->booking_status }}
                </span>
            </div>
            <div class="card-body">
                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-shop"></i> B2B Vendor</div>
                    <div class="fw-semibold">{{ $booking->b2bVendor->business_name ?? 'B2C' }}</div>
                </div>

                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-person-vcard"></i> Customer Details</div>
                    <div class="row g-3">
                        <div class="col-md-6"><small class="text-muted d-block">Customer Name</small><strong>{{ $booking->customer_name }}</strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Booking Reference</small><strong>{{ $booking->booking_id }}</strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Email Address</small><strong>{{ $booking->email ?: '—' }}</strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Phone Number</small><strong>{{ $booking->phone ?: '—' }}</strong></div>
                        @if($booking->billing_state)
                        <div class="col-md-6"><small class="text-muted d-block">Billing State</small><strong>{{ $booking->billing_state }}</strong></div>
                        @endif
                    </div>
                </div>

                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-box-seam"></i> Package &amp; Schedule</div>
                    <div class="row g-3">
                        <div class="col-md-6"><small class="text-muted d-block">Travel Package</small><strong>{{ $booking->package->title ?? 'N/A' }}</strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Travel Date</small><strong>{{ $booking->travel_date->format('d/m/Y') }}</strong></div>
                    </div>
                </div>

                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-cash-coin"></i> Pricing</div>
                    <div class="row g-3">
                        <div class="col-md-4"><small class="text-muted d-block">Number of Guests</small><strong class="num">{{ $booking->persons }}</strong></div>
                        <div class="col-md-4">
                            <small class="text-muted d-block">Unit Price / Guest (actual)</small>
                            <strong class="num">{{ $money->format($money->unitPrice) }}</strong>
                            @unless($money->isInr())
                            <div class="mt-1">
                                <span class="badge bg-success-subtle text-success fw-normal" style="font-size:0.78rem;">≈ {{ $money->inr($money->unitPrice) }} / guest (INR)</span>
                            </div>
                            @endunless
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block">Total Amount ({{ $money->currency->code }})</small>
                            <strong class="num">{{ $money->currency->format($money->total, 2) }}</strong>
                            @if($money->tax > 0)
                            <div class="form-text small text-muted">
                                Subtotal: {{ $money->format($money->subtotal) }} + Tax: {{ $money->format($money->tax) }}
                                @foreach($booking->tax_breakdown ?? [] as $line)
                                    <br>{{ $line['name'] ?? 'Tax' }} ({{ number_format((float) ($line['percentage'] ?? 0), 2) }}%): {{ $money->format($line['amount'] ?? 0) }}
                                @endforeach
                            </div>
                            @elseif($money->subtotal > 0)
                            <div class="form-text small text-muted">Subtotal: {{ $money->format($money->subtotal) }} (no tax)</div>
                            @endif
                            @unless($money->isInr())
                                @include('admin.partials.inr-equivalent')
                            @endunless
                        </div>
                    </div>
                </div>

                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-chat-left-text"></i> Notes &amp; Supplier</div>
                    <small class="text-muted d-block">Customer Notes / Special Request</small>
                    <div class="mb-3" style="white-space: pre-line;">{{ $booking->notes ?: '—' }}</div>
                    <small class="text-muted d-block">Assigned Supplier</small>
                    <strong>{{ $booking->vendor->name ?? 'Unassigned' }}</strong>
                </div>

                <div class="booking-section">
                    <div class="booking-section-title"><i class="bi bi-flag"></i> Status</div>
                    <div class="row g-3">
                        <div class="col-md-6"><small class="text-muted d-block">Booking Status</small><strong>{{ $booking->booking_status }}</strong></div>
                        <div class="col-md-6"><small class="text-muted d-block">Payment Status</small><strong>{{ $booking->payment_status ?? 'Pending' }}</strong></div>
                        @if($booking->payment_method)
                        <div class="col-md-6"><small class="text-muted d-block">Payment Method</small><strong>{{ $booking->payment_method }}</strong></div>
                        @endif
                        @if($booking->payment_transaction_id)
                        <div class="col-md-6"><small class="text-muted d-block">Txn ID</small><strong style="word-break: break-all;">{{ $booking->payment_transaction_id }}</strong></div>
                        @endif
                    </div>
                </div>

                <a href="{{ route('admin.bookings.index') }}" class="btn btn-light">Back to List</a>
            </div>
        </div>

        @include('admin.partials.driver-details')
    </div>
    <div class="col-lg-4 booking-sidebar">
        @if($booking->package)
        <div class="card card-custom mb-4">
            <div class="card-header">
                <span>Package Preview</span>
            </div>
            <div class="card-body">
                <h6 class="fw-semibold mb-2">{{ $booking->package->title }}</h6>
                <p class="small text-muted mb-2">{{ $booking->package->location }}</p>
                @if($booking->activity_meta)
                    <ul class="list-unstyled small mb-3">
                        @if(($booking->activity_meta['booking_type'] ?? 'full') === 'ticket_only')
                            <li><span class="badge bg-info-subtle text-info">Entry Ticket Only</span></li>
                        @elseif(!empty($booking->activity_meta['selected_service_mode']))
                            <li class="text-muted">Service: <strong>{{ strtoupper($booking->activity_meta['selected_service_mode']) }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['route_title']))
                            <li class="text-muted">Route: <strong>{{ $booking->activity_meta['route_title'] }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['selected_spots']))
                            <li class="text-muted">Add-ons: <strong>{{ implode(', ', $booking->activity_meta['selected_spots']) }}</strong></li>
                        @endif
                        @if(!empty($booking->activity_meta['vehicle_name']))
                            <li class="text-muted">Vehicle: <strong>{{ $booking->activity_meta['vehicle_name'] }}</strong> ({{ $booking->activity_meta['vehicle_type'] ?? '' }})</li>
                        @endif
                    </ul>
                @endif
            </div>
        </div>
        @endif

        @include('admin.partials.price-converter', ['title' => 'Price in Other Currencies', 'selected' => $money->currency->code])

        @if($booking->flight_number || $booking->hotel_name)
        <div class="card card-custom mt-3">
            <div class="card-header">Trip Information</div>
            <div class="card-body small">
                @if($booking->flight_number)
                    <div class="text-muted mb-1">Flight: <strong>{{ $booking->flight_number }}</strong></div>
                @endif
                @if($booking->hotel_name)
                    <div class="text-muted">Hotel: <strong>{{ $booking->hotel_name }}</strong></div>
                @endif
            </div>
        </div>
        @endif

        @include('admin.partials.booking-documents')

        <div class="card card-custom mt-3">
            <div class="card-header">
                <span>Action Log</span>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0 small">
                    <li class="mb-2">
                        <i class="bi bi-clock-history text-muted me-1"></i>
                        Created: <strong>{{ $booking->created_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</strong>
                    </li>
                    <li>
                        <i class="bi bi-pencil-square text-muted me-1"></i>
                        Last Updated: <strong>{{ $booking->updated_at->timezone('Asia/Kolkata')->format('d/m/Y H:i') }}</strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
