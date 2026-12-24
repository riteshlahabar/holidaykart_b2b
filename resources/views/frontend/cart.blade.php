@extends('layouts.frontend')

@section('title', 'Your Cart - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('body_class', 'transfer-page cart-page')

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.4">
<link rel="stylesheet" href="{{ asset('assets/css/cart.css') }}?v=12">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/css/intlTelInput.css">
<style>
.iti { width: 100%; }
.iti .form-control { padding-left: 52px; }
.iti--separate-dial-code .iti__selected-flag {
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    border-top-left-radius: 0.375rem;
    border-bottom-left-radius: 0.375rem;
}
.iti--separate-dial-code.iti--show-flags .iti__selected-dial-code {
    font-weight: 700;
    color: #0f172a;
}
.iti__country-list { z-index: 2000; }
.custom-confirm-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s ease, visibility 0.2s ease;
}
.custom-confirm-modal-backdrop.show {
    opacity: 1;
    visibility: visible;
}
.custom-confirm-modal-box {
    width: 100%;
    max-width: 400px;
    padding: 2rem 1.75rem 1.5rem;
    text-align: center;
    background: #fff;
    border-radius: 1rem;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
}
.custom-confirm-modal-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 3.5rem;
    height: 3.5rem;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    background: rgba(220, 53, 69, 0.1);
    border-radius: 50%;
}
.custom-confirm-modal-title {
    margin-bottom: 0.5rem;
    font-size: 1.25rem;
    font-weight: 700;
    color: #0f172a;
}
.custom-confirm-modal-text {
    margin-bottom: 1.5rem;
    font-size: 0.9375rem;
    color: #64748b;
    line-height: 1.5;
}
.custom-confirm-modal-actions {
    display: flex;
    gap: 0.75rem;
    justify-content: center;
}
.custom-confirm-modal-actions .btn {
    min-width: 7rem;
    padding: 0.5rem 1.25rem;
    font-weight: 600;
    border-radius: 0.5rem;
}
.cart-terms-box {
    padding: 0.75rem 0.85rem;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    background: #f8fafc;
}
.cart-terms-box .form-check-input {
    margin-top: 0.2rem;
    border-color: #94a3b8;
}
.cart-terms-box .form-check-input:checked {
    background-color: #f37021;
    border-color: #f37021;
}
.cart-terms-link {
    color: #f37021;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 2px;
}
.cart-terms-link:hover {
    color: #d45f16;
}
.cart-terms-modal-box {
    max-width: 560px;
    text-align: left;
    max-height: min(85vh, 640px);
    display: flex;
    flex-direction: column;
}
.cart-terms-modal-box .custom-confirm-modal-title {
    text-align: left;
    margin-bottom: 0.75rem;
}
.cart-terms-modal-body {
    flex: 1 1 auto;
    overflow-y: auto;
    word-break: break-word;
    font-size: 0.9rem;
    line-height: 1.55;
    color: #334155;
    margin-bottom: 1.25rem;
    padding-right: 0.25rem;
}
.cart-terms-modal-body p {
    margin-bottom: 0.75rem;
}
.cart-terms-modal-body p:last-child {
    margin-bottom: 0;
}
.cart-terms-modal-body ul,
.cart-terms-modal-body ol {
    margin: 0 0 0.75rem;
    padding-left: 1.25rem;
}
.cart-terms-modal-body strong,
.cart-terms-modal-body b {
    color: #0f172a;
    font-weight: 700;
}
.cart-terms-modal-body a {
    color: #f37021;
    font-weight: 600;
}
.cart-terms-modal-box .custom-confirm-modal-actions {
    justify-content: flex-end;
    margin-top: 0;
}
.custom-upload-card {
    transition: all 0.25s ease;
    border-style: dashed !important;
    border-width: 2px !important;
    border-color: #cbd5e1 !important;
}
.custom-upload-card:hover {
    border-color: #3b82f6 !important;
    background-color: #f8fafc !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
}
.custom-upload-card.is-invalid {
    border-color: #dc3545 !important;
}
.custom-upload-card.bg-success-subtle {
    border-color: #10b981 !important;
    background-color: #f0fdf4 !important;
}
</style>
@endsection

@section('content')
@php
    $guestContact = $guestContact ?? [];
    $defaultGuestName = old('customer_name', $guestContact['customer_name'] ?? '');
    $defaultGuestEmail = old('customer_email', $guestContact['customer_email'] ?? '');
    $defaultGuestPhone = old('customer_phone', $guestContact['customer_phone'] ?? '');
    $contactInfoMode = old('contact_info_mode', count($cart) > 1 ? 'different' : 'same');
    $cartIsTransfersOnly = collect($cart)->isNotEmpty() && collect($cart)->every(fn ($item) => ($item['type'] ?? '') === 'transfer');
    $itemsWithUploads = [];
    $transportTypes = \App\Models\TransferVehicle::transportTypeOptions();

@endphp

<div class="transfer-booking-page">
<div class="breadcrumb-section four">
    <div class="container">
        <div class="banner-content">
            <ul class="breadcrumb-list">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li>Your Cart</li>
            </ul>
            <h1>Your Cart</h1>
            <p class="banner-subtitle">Review your selected packages and transfers before checkout.</p>
        </div>
    </div>
</div>

<div class="transfer-booking-section cart-page-wrap">
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(empty($cart))
            <div class="card border-0 shadow-sm text-center p-5 rounded-4">
                <div class="card-body">
                    <i class="bi bi-cart-x text-muted mb-3" style="font-size: 3rem;"></i>
                    <h3 class="mb-2">Your cart is empty</h3>
                    <p class="text-muted mb-4">Browse packages or book a transfer to get started.</p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="{{ route('packages') }}" class="primary-btn1"><span>Browse Packages</span><span>Browse Packages</span></a>
                        <a href="{{ route('transfer') }}" class="primary-btn1 black-bg"><span>Book Transfer</span><span>Book Transfer</span></a>
                    </div>
                </div>
            </div>
        @else
            <form action="{{ route('cart.checkout') }}" method="POST" enctype="multipart/form-data" class="cart-checkout-form" id="cart-checkout-form">
                @csrf
                <input type="hidden" name="display_currency_code" id="cart-display-currency" value="{{ $summary['currency_code'] }}">
                <div class="cart-widget-title mb-4">
                    <h4 class="mb-0 cart-section-title">Cart Items ({{ count($cart) }})</h4>
                </div>
                <div class="row g-4 align-items-start">
                    <div class="col-lg-8">
                        @foreach($cart as $item)
                            @php
                                $itemPickupTime = old('items.'.$item['id'].'.pickup_time', $item['pickup_time'] ?? '');
                                $itemPickupTimeDisplay = $itemPickupTime;
                                if ($itemPickupTimeDisplay) {
                                    try {
                                        $itemPickupTimeDisplay = \Carbon\Carbon::parse($itemPickupTimeDisplay)->format('g:i A');
                                    } catch (\Exception $e) {
                                        $itemPickupTimeDisplay = $itemPickupTime;
                                    }
                                }

                                $route = null;
                                $routeCategory = 'arrival';
                                if ($item['type'] === 'transfer' && !empty($item['transfer_route_id'])) {
                                    $route = \App\Models\TransferRoute::with(['pickupSpot', 'dropoffSpot'])->find($item['transfer_route_id']);
                                    if ($route) {
                                        $routeCategory = $route->category ?: 'arrival';
                                        if ($routeCategory !== 'intercity') {
                                            $titleLower = strtolower($route->title);
                                            if (str_contains($titleLower, 'hotel to hotel') || (str_contains($titleLower, 'hotel') && str_contains($titleLower, 'to') && substr_count($titleLower, 'hotel') >= 2)) {
                                                $routeCategory = 'intercity';
                                            }
                                        }
                                    }
                                }
                                $isIntercity = $item['type'] === 'transfer' && $routeCategory === 'intercity';
                                $itemsWithUploads[] = [
                                    'id' => $item['id'],
                                    'title' => $item['title'],
                                    'require_air_ticket' => (($item['type'] === 'transfer' && !$isIntercity) || ($item['type'] === 'package' && !empty($item['is_activity']))),
                                    'require_hotel_booking' => (($item['type'] === 'package' && !empty($item['is_activity'])) || ($item['type'] === 'transfer' && $routeCategory === 'arrival')),
                                    'air_ticket_exists' => !empty($item['air_ticket']),
                                    'hotel_booking_exists' => !empty($item['hotel_booking']),
                                ];

                                $itemImage = null;
                                if (!empty($item['image'])) {
                                    $itemImage = str_starts_with($item['image'], 'http') ? $item['image'] : asset($item['image']);
                                } elseif ($item['type'] === 'package') {
                                    $itemImage = asset('assets/img/innerpages/cart-img1.png');
                                } else {
                                    $itemImage = asset('assets/img/transfer/car_gallery_1.png');
                                }

                                $activityTimeSlots = [];
                                if ($item['type'] === 'package' && !empty($item['is_activity']) && !empty($item['package_id'])) {
                                    $slotPackage = \App\Models\TravelPackage::find($item['package_id']);
                                    $activityTimeSlots = $slotPackage ? $slotPackage->bookingTimeSlots() : [];
                                }

                                $vehicleLabel = '';
                                $transferBasePrice = 0.0;
                                $transferPriceLines = [];
                                if ($item['type'] === 'transfer') {
                                    $routeVehicleTypes = $route
                                        ? \App\Models\TransferVehicle::transportTypeOptions(
                                            ! empty($route->allowed_vehicle_ids) ? $route->allowed_vehicle_ids : null,
                                            $route->vehicle_prices
                                        )
                                        : $transportTypes;
                                    if (! empty($item['vehicle_selection'])) {
                                        $vehicleLabel = \App\Models\TransferVehicle::mixSummaryLabel($item['vehicle_selection'], $routeVehicleTypes);
                                        $optionsByType = collect($routeVehicleTypes)->keyBy('type');
                                        $vehicleSum = 0.0;
                                        foreach ($item['vehicle_selection'] as $vType => $qty) {
                                            $qty = (int) $qty;
                                            if ($qty <= 0) {
                                                continue;
                                            }
                                            $option = $optionsByType->get($vType);
                                            if (! $option) {
                                                continue;
                                            }
                                            $vehicleSum += (float) $option['price'] * $qty;
                                        }
                                        $subtotal = (float) ($item['subtotal'] ?? 0);
                                        if ($vehicleSum <= 0 && $subtotal > 0) {
                                            $transferBasePrice = $subtotal;
                                        } else {
                                            if ($subtotal > $vehicleSum + 0.009) {
                                                $transferBasePrice = $subtotal - $vehicleSum;
                                            }
                                            if ($vehicleSum > 0) {
                                                $transferPriceLines[] = [
                                                    'label' => $vehicleLabel ?: 'Car',
                                                    'amount' => $vehicleSum,
                                                ];
                                            }
                                        }
                                    } elseif ($subtotal = (float) ($item['subtotal'] ?? 0)) {
                                        $transferBasePrice = $subtotal;
                                    }
                                } elseif (!empty($item['is_activity']) && (!empty($item['activity_vehicle_mix_label']) || !empty($item['activity_vehicle_name']))) {
                                    if (!empty($item['activity_vehicle_mix_label'])) {
                                        $vehicleLabel = $item['activity_vehicle_mix_label'];
                                    } else {
                                        $qtyLabel = !empty($item['activity_vehicle_qty']) && (int)$item['activity_vehicle_qty'] > 1 ? ($item['activity_vehicle_qty'] . 'x ') : '';
                                        $vehicleLabel = $qtyLabel . trim(($item['activity_vehicle_type'] ?? '') . ' - ' . ($item['activity_vehicle_name'] ?? ''));
                                    }
                                }
                            @endphp

                            <div class="card cart-item-card border-0 shadow-sm mb-4 rounded-4 overflow-hidden"
                                id="cart-item-{{ $item['id'] }}"
                                data-cart-item-id="{{ $item['id'] }}"
                                data-cart-item-type="{{ $item['type'] }}"
                                data-cart-item-currency="{{ $item['currency_code'] ?? 'INR' }}"
                                data-cart-item-symbol="{{ $item['currency_symbol'] ?? '₹' }}"
                                data-cart-admin-discount="{{ $item['admin_discount'] ?? 0 }}"
                                data-cart-pre-tax="{{ $item['subtotal'] ?? (!empty($item['is_activity']) ? (($item['unit_price'] ?? 0) * max(1, (int) ($item['persons'] ?? 1)) + (float) ($item['vehicle_surcharge'] ?? 0)) : ($item['type'] === 'transfer' ? $item['total_price'] : (($item['unit_price'] ?? 0) * max(1, $item['persons'] ?? 1)))) }}"
                                data-cart-tax-json='@json($item["tax_breakdown"] ?? [])'
                                data-cart-taxes-config='@json($item["taxes_config"] ?? [])'
                                @if($item['type'] === 'transfer')
                                data-transfer-base-price="{{ $transferBasePrice }}"
                                data-transfer-price-lines='@json($transferPriceLines)'
                                @endif
                            >
                                <div class="card-body p-4">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                                        <div class="d-flex gap-3 flex-grow-1">
                                            <div class="flex-shrink-0">
                                                <img src="{{ $itemImage }}" alt="{{ $item['title'] }}" class="cart-item-thumb img-fluid w-100">
                                            </div>
                                            <div>
                                                <span class="badge cart-item-badge mb-2 text-uppercase {{ $item['type'] === 'package' ? 'cart-item-badge--package' : 'cart-item-badge--transfer' }}">
                                                    {{ $item['type'] === 'package' ? 'Package' : 'Transfer' }}
                                                </span>
                                                <h5 class="mb-1 text-dark">{{ $item['title'] }}</h5>
                                                @if($item['type'] === 'package' && !empty($item['location']))
                                                    <p class="text-muted small mb-0"><i class="bi bi-geo-alt me-1"></i>{{ $item['location'] }}</p>
                                                @endif
                                                @if($vehicleLabel)
                                                    <p class="text-muted small mb-0"><i class="bi bi-car-front me-1"></i>{{ $vehicleLabel }}</p>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="text-end">
                                            <div class="cart-item-price d-none">
                                                @include('frontend.partials.hk-price', [
                                                    'decimals' => 2,
                                                    'amount' => $item['total_price'],
                                                    'currencyCode' => $item['currency_code'] ?? 'INR',
                                                    'symbol' => $item['currency_symbol'] ?? '₹',
                                                    'class' => 'd-inline cart-item-total-price',
                                                    'id' => 'cart-item-total-' . $item['id'],
                                                    'tag' => 'span',
                                                    'noConvert' => false,
                                                ])
                                            </div>
                                            <button type="button"
                                                class="btn btn-link btn-sm text-danger px-0 js-remove-item-btn"
                                                data-action="{{ route('cart.remove') }}"
                                                data-id="{{ $item['id'] }}"
                                                title="Remove item">
                                                <i class="bi bi-trash"></i> Remove
                                            </button>
                                        </div>
                                    </div>

                                    <div class="row g-2 mt-3 pt-3 border-top">
                                        <div class="col-12 col-md-6">
                                            @include('frontend.partials.billing-state-select', [
                                                'name' => 'items['.$item['id'].'][billing_state]',
                                                'id' => 'billing-state-'.$item['id'],
                                                'value' => old('items.'.$item['id'].'.billing_state', $item['billing_state'] ?? ''),
                                                'wrapperClass' => 'mb-0',
                                                'labelClass' => 'form-label small fw-semibold text-dark mb-1',
                                                'class' => 'form-control-sm'.($errors->has('items.'.$item['id'].'.billing_state') ? ' is-invalid' : ''),
                                            ])
                                            @error('items.'.$item['id'].'.billing_state')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            <p class="small text-muted mb-0 mt-1">GST for this {{ $item['type'] === 'transfer' ? 'transfer' : 'package' }} is based on the billing state you select here.</p>
                                        </div>
                                    </div>

                                    <div class="row g-2 mt-1 cart-item-meta">
                                        <div class="col-6">
                                            <i class="bi bi-calendar-event me-1"></i><strong>Date:</strong>
                                            {{ \Carbon\Carbon::parse($item['travel_date'])->format('d/m/Y') }}
                                        </div>
                                        <div class="col-6">
                                            <i class="bi bi-clock me-1"></i><strong>Time:</strong>
                                            <span class="js-cart-item-time-label">{{ $itemPickupTimeDisplay ?: '—' }}</span>
                                        </div>
                                        <div class="col-6">
                                            <i class="bi bi-people me-1"></i><strong>Passengers:</strong>
                                            {{ $item['persons'] }} ({{ $item['adults'] }}A, {{ $item['children'] }}C, {{ $item['infants'] }}I)
                                        </div>
                                        @if($item['type'] === 'package' && !empty($item['duration']))
                                            <div class="col-6">
                                                <i class="bi bi-hourglass-split me-1"></i><strong>Duration:</strong> {{ $item['duration'] }}
                                            </div>
                                        @endif
                                        @if($item['type'] === 'transfer')
                                            @if(!empty($item['flight_number']))
                                                <div class="col-6">
                                                    <i class="bi bi-airplane me-1"></i><strong>Flight:</strong> {{ $item['flight_number'] }}
                                                </div>
                                            @endif
                                            @if(!empty($item['customer_phone']))
                                                <div class="col-6">
                                                    <i class="bi bi-telephone me-1"></i><strong>Customer number:</strong> {{ $item['customer_phone'] }}
                                                </div>
                                            @endif
                                        @endif
                                    </div>

                    <div class="row g-2 mt-3 pt-3 border-top cart-item-time-section">
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                <i class="bi bi-clock me-1 text-primary"></i>Pickup / Start Time <span class="text-danger">*</span>
                            </label>
                            @if(!empty($activityTimeSlots))
                                <div class="cart-time-slot-group d-flex flex-wrap gap-2" role="group" aria-label="Pickup time slot">
                                    @foreach($activityTimeSlots as $slot)
                                        @php
                                            try {
                                                $slotLabel = \Carbon\Carbon::createFromFormat('H:i', $slot)->format('g:i A');
                                            } catch (\Exception $e) {
                                                $slotLabel = $slot;
                                            }
                                            $slotChecked = $itemPickupTime === $slot;
                                        @endphp
                                        <label class="cart-time-slot-btn {{ $slotChecked ? 'is-selected' : '' }}">
                                            <input type="radio"
                                                name="items[{{ $item['id'] }}][pickup_time]"
                                                class="cart-time-slot-radio js-cart-item-time-input"
                                                value="{{ $slot }}"
                                                {{ $slotChecked ? 'checked' : '' }}
                                                required>
                                            <span>{{ $slotLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <input type="time"
                                    name="items[{{ $item['id'] }}][pickup_time]"
                                    class="form-control form-control-sm cart-item-time-input js-cart-item-time-input {{ $errors->has('items.'.$item['id'].'.pickup_time') ? 'is-invalid' : '' }}"
                                    required
                                    value="{{ $itemPickupTime ?: '12:00' }}">
                            @endif
                            @error('items.'.$item['id'].'.pickup_time')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                                    @if(!empty($item['offers_both_services']) && ($item['activity_booking_type'] ?? 'full') !== 'ticket_only')
                                        @php
                                            $selectedServiceMode = old('items.'.$item['id'].'.activity_service_mode', $item['activity_service_mode'] ?? '');
                                        @endphp
                                        <div class="mt-3 pt-3 border-top">
                                            <label class="form-label small fw-semibold text-dark mb-2">
                                                <i class="bi bi-sliders me-1 text-primary"></i>Service Type <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex flex-wrap gap-2">
                                                <label class="form-check border rounded px-3 py-2 mb-0 {{ $selectedServiceMode === 'sic' ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                                                    <input class="form-check-input" type="radio"
                                                        name="items[{{ $item['id'] }}][activity_service_mode]"
                                                        value="sic"
                                                        {{ $selectedServiceMode === 'sic' ? 'checked' : '' }}
                                                        required>
                                                    <span class="form-check-label small ms-1">
                                                        <strong>SIC Shared</strong>
                                                        <span class="text-muted d-block">Group coach tour</span>
                                                    </span>
                                                </label>
                                                <label class="form-check border rounded px-3 py-2 mb-0 {{ $selectedServiceMode === 'pvt' ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                                                    <input class="form-check-input" type="radio"
                                                        name="items[{{ $item['id'] }}][activity_service_mode]"
                                                        value="pvt"
                                                        {{ $selectedServiceMode === 'pvt' ? 'checked' : '' }}>
                                                    <span class="form-check-label small ms-1">
                                                        <strong>PVT Private</strong>
                                                        <span class="text-muted d-block">Private vehicle / tour</span>
                                                    </span>
                                                </label>
                                            </div>
                                            @error('items.'.$item['id'].'.activity_service_mode')
                                                <div class="text-danger small mt-2">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @elseif(!empty($item['is_activity']) && ($item['activity_booking_type'] ?? 'full') === 'ticket_only')
                                        <div class="mt-3 pt-3 border-top">
                                            <span class="badge bg-info-subtle text-info"><i class="bi bi-ticket-perforated me-1"></i>Entry Ticket Only</span>
                                        </div>
                                    @elseif(!empty($item['is_activity']) && !empty($item['activity_service_mode']))
                                        <div class="mt-3 pt-3 border-top">
                                            <span class="text-muted small">Service:</span>
                                            <span class="badge {{ $item['activity_service_mode'] === 'pvt' ? 'bg-warning text-dark' : 'bg-primary' }} ms-1">
                                                {{ $item['activity_service_mode'] === 'pvt' ? 'PVT Private' : 'SIC Shared' }}
                                            </span>
                                        </div>
                                    @endif

                                    @if(!empty($item['is_activity']) && ($item['activity_booking_type'] ?? 'full') !== 'ticket_only')
                                        @include('frontend.partials.cart-activity-picker', [
                                            'item' => $item,
                                            'activityCatalogs' => $activityCatalogs ?? [],
                                            'activityVehicles' => $activityVehicles ?? collect(),
                                            'vehicleTypesMap' => $vehicleTypesMap ?? [],
                                        ])
                                    @endif

                                    @if($item['type'] === 'transfer')
                                        <div class="row g-3 mt-2 pt-3 border-top">
                                            @if($isIntercity)
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold text-dark mb-1">Pickup Location <span class="text-danger">*</span></label>
                                                    <input type="text"
                                                        name="items[{{ $item['id'] }}][pickup_custom]"
                                                        class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.pickup_custom') ? 'is-invalid' : '' }}"
                                                        required
                                                        value="{{ old('items.'.$item['id'].'.pickup_custom', $item['pickup_custom'] ?? '') }}"
                                                        placeholder="Hotel or address">
                                                @error('items.'.$item['id'].'.pickup_custom')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold text-dark mb-1">Drop-off Location <span class="text-danger">*</span></label>
                                                    <input type="text"
                                                        name="items[{{ $item['id'] }}][dropoff_custom]"
                                                        class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.dropoff_custom') ? 'is-invalid' : '' }}"
                                                        required
                                                        value="{{ old('items.'.$item['id'].'.dropoff_custom', $item['dropoff_custom'] ?? '') }}"
                                                        placeholder="Hotel or address">
                                                @error('items.'.$item['id'].'.dropoff_custom')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                                </div>
                                            @else
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold text-dark mb-1">Flight Number <span class="text-danger">*</span></label>
                                                    <input type="text"
                                                        name="items[{{ $item['id'] }}][flight_number]"
                                                        class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.flight_number') ? 'is-invalid' : '' }}"
                                                        required
                                                        value="{{ old('items.'.$item['id'].'.flight_number', $item['flight_number'] ?? '') }}"
                                                        placeholder="e.g. TG123">
                                                @error('items.'.$item['id'].'.flight_number')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold text-dark mb-1">Hotel Name / Destination <span class="text-danger">*</span></label>
                                                    <input type="text"
                                                        name="items[{{ $item['id'] }}][hotel_name]"
                                                        class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.hotel_name') ? 'is-invalid' : '' }}"
                                                        required
                                                        value="{{ old('items.'.$item['id'].'.hotel_name', $item['hotel_name'] ?? '') }}"
                                                        placeholder="e.g. Hilton Pattaya">
                                                @error('items.'.$item['id'].'.hotel_name')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if($item['type'] === 'package' && !empty($item['is_activity']))
                                        <div class="row g-3 mt-2 pt-3 border-top">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold text-dark mb-1"><i class="bi bi-airplane me-1"></i>Flight Number <span class="text-danger">*</span></label>
                                                <input type="text"
                                                    name="items[{{ $item['id'] }}][flight_number]"
                                                    class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.flight_number') ? 'is-invalid' : '' }}"
                                                    required
                                                    value="{{ old('items.'.$item['id'].'.flight_number', $item['flight_number'] ?? '') }}"
                                                    placeholder="e.g. TG123">
                                                @error('items.'.$item['id'].'.flight_number')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold text-dark mb-1"><i class="bi bi-building me-1"></i>Hotel Name <span class="text-danger">*</span></label>
                                                <input type="text"
                                                    name="items[{{ $item['id'] }}][hotel_name]"
                                                    class="form-control form-control-sm {{ $errors->has('items.'.$item['id'].'.hotel_name') ? 'is-invalid' : '' }}"
                                                    required
                                                    value="{{ old('items.'.$item['id'].'.hotel_name', $item['hotel_name'] ?? '') }}"
                                                    placeholder="e.g. Hilton Pattaya">
                                                @error('items.'.$item['id'].'.hotel_name')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    @endif

                                    <div class="cart-item-contact-fields mt-3 pt-3 border-top {{ $contactInfoMode === 'different' ? '' : 'd-none' }}">
                                        <h6 class="small fw-bold text-dark mb-3">Traveler contact for this item</h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold text-dark mb-1">Full Name <span class="text-danger">*</span></label>
                                                <input type="text"
                                                    name="items[{{ $item['id'] }}][customer_name]"
                                                    class="form-control form-control-sm cart-item-contact-input {{ $errors->has('items.'.$item['id'].'.customer_name') ? 'is-invalid' : '' }}"
                                                    value="{{ old('items.'.$item['id'].'.customer_name', $item['customer_name'] ?? $defaultGuestName) }}"
                                                    placeholder="Traveler name">
                                                @error('items.'.$item['id'].'.customer_name')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold text-dark mb-1">Email <span class="text-danger">*</span></label>
                                                <input type="email"
                                                    name="items[{{ $item['id'] }}][customer_email]"
                                                    class="form-control form-control-sm cart-item-contact-input {{ $errors->has('items.'.$item['id'].'.customer_email') ? 'is-invalid' : '' }}"
                                                    value="{{ old('items.'.$item['id'].'.customer_email', $item['customer_email'] ?? $defaultGuestEmail) }}"
                                                    placeholder="traveler@email.com">
                                                @error('items.'.$item['id'].'.customer_email')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold text-dark mb-1">Phone / WhatsApp <span class="text-danger">*</span></label>
                                                <input type="tel"
                                                    name="items[{{ $item['id'] }}][customer_phone]"
                                                    class="form-control form-control-sm cart-item-contact-input js-intl-phone {{ $errors->has('items.'.$item['id'].'.customer_phone') ? 'is-invalid' : '' }}"
                                                    value="{{ old('items.'.$item['id'].'.customer_phone', $item['customer_phone'] ?? $defaultGuestPhone) }}"
                                                    placeholder="+66 ...">
                                                @error('items.'.$item['id'].'.customer_phone')
                                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="card cart-form-card border-0 shadow-sm rounded-4">
                            <div class="card-body p-4">
                                <h5 class="mb-3 cart-section-title">Contact Details</h5>

                                @if(count($cart) > 1)
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-dark d-block mb-2">Contact information</label>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input js-contact-info-mode" type="radio" name="contact_info_mode" id="contact-mode-same" value="same" {{ $contactInfoMode === 'same' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="contact-mode-same">Same for all items</label>
                                        </div>
                                        <div class="form-check form-check-inline">
                                            <input class="form-check-input js-contact-info-mode" type="radio" name="contact_info_mode" id="contact-mode-different" value="different" {{ $contactInfoMode === 'different' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="contact-mode-different">Different per item</label>
                                        </div>
                                    </div>
                                @else
                                    <input type="hidden" name="contact_info_mode" value="same">
                                @endif

                                <div class="cart-contact-fields {{ $contactInfoMode === 'different' ? 'd-none' : '' }}">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-dark">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="customer_name" class="form-control cart-contact-input @error('customer_name') is-invalid @enderror"
                                            value="{{ $defaultGuestName }}"
                                            placeholder="Traveler full name"
                                            required>
                                        @error('customer_name')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-dark">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" name="customer_email" class="form-control cart-contact-input @error('customer_email') is-invalid @enderror"
                                            value="{{ $defaultGuestEmail }}"
                                            placeholder="traveler@email.com"
                                            required>
                                        @error('customer_email')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label small fw-bold text-dark">Customer number (Phone / WhatsApp) <span class="text-danger">*</span></label>
                                        <input type="tel" name="customer_phone" class="form-control cart-contact-input js-intl-phone @error('customer_phone') is-invalid @enderror"
                                            value="{{ $defaultGuestPhone }}"
                                            placeholder="+91 98765 43210"
                                            required>
                                        @error('customer_phone')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        @php
                            $hasItemUploads = collect($itemsWithUploads)->contains(fn($i) => $i['require_air_ticket'] || $i['require_hotel_booking']);
                        @endphp
                        <div class="card cart-form-card border-0 shadow-sm rounded-4 mt-4">
                            <div class="card-body p-4">
                                <h5 class="mb-3 cart-section-title">Required Documents & Uploads</h5>
                                
                                    <p class="small text-muted mb-3">
                                        Please upload the following identity documents to complete your booking.
                                    </p>
                                    <div class="row g-3 mb-4">
                                        <div class="col-md-4">
                                            <div class="card p-3 border border-dashed rounded-3 bg-light text-center h-100 position-relative custom-upload-card @error('passport_front') is-invalid @enderror">
                                                <div class="mb-2">
                                                    <i class="bi bi-person-bounding-box text-primary fs-3"></i>
                                                </div>
                                                <h6 class="fw-semibold text-dark mb-1 small">Passport Front <span class="text-danger">*</span></h6>
                                                <p class="text-muted small mb-2" style="font-size: 11px;">PDF, JPG, JPEG, PNG (Max 5MB)</p>
                                                
                                                <label class="btn btn-sm btn-outline-primary px-3 mb-0 mt-auto" style="cursor: pointer;">
                                                    <i class="bi bi-file-earmark-plus me-1"></i> Choose File
                                                    <input type="file" name="passport_front" class="d-none js-custom-file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                                </label>
                                                <div class="js-file-selected-name text-success small fw-medium mt-2 d-none">
                                                    <i class="bi bi-check-circle-fill me-1"></i> <span>Selected file</span>
                                                </div>
                                                @error('passport_front')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card p-3 border border-dashed rounded-3 bg-light text-center h-100 position-relative custom-upload-card @error('passport_back') is-invalid @enderror">
                                                <div class="mb-2">
                                                    <i class="bi bi-person-bounding-box text-primary fs-3"></i>
                                                </div>
                                                <h6 class="fw-semibold text-dark mb-1 small">Passport Back <span class="text-danger">*</span></h6>
                                                <p class="text-muted small mb-2" style="font-size: 11px;">PDF, JPG, JPEG, PNG (Max 5MB)</p>
                                                
                                                <label class="btn btn-sm btn-outline-primary px-3 mb-0 mt-auto" style="cursor: pointer;">
                                                    <i class="bi bi-file-earmark-plus me-1"></i> Choose File
                                                    <input type="file" name="passport_back" class="d-none js-custom-file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                                </label>
                                                <div class="js-file-selected-name text-success small fw-medium mt-2 d-none">
                                                    <i class="bi bi-check-circle-fill me-1"></i> <span>Selected file</span>
                                                </div>
                                                @error('passport_back')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="card p-3 border border-dashed rounded-3 bg-light text-center h-100 position-relative custom-upload-card @error('pan_card_registration') is-invalid @enderror">
                                                <div class="mb-2">
                                                    <i class="bi bi-card-text text-primary fs-3"></i>
                                                </div>
                                                <h6 class="fw-semibold text-dark mb-1 small">PAN Card Registration <span class="text-danger">*</span></h6>
                                                <p class="text-muted small mb-2" style="font-size: 11px;">PDF, JPG, JPEG, PNG (Max 5MB)</p>
                                                
                                                <label class="btn btn-sm btn-outline-primary px-3 mb-0 mt-auto" style="cursor: pointer;">
                                                    <i class="bi bi-file-earmark-plus me-1"></i> Choose File
                                                    <input type="file" name="pan_card_registration" class="d-none js-custom-file-input" accept=".pdf,.jpg,.jpeg,.png" required>
                                                </label>
                                                <div class="js-file-selected-name text-success small fw-medium mt-2 d-none">
                                                    <i class="bi bi-check-circle-fill me-1"></i> <span>Selected file</span>
                                                </div>
                                                @error('pan_card_registration')
                                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                @if($hasItemUploads)
                                    <hr class="my-4">
                                    <p class="small text-muted mb-3">Please upload the required travel documents for your package or activity items below.</p>
                                    <div class="row g-3">
                                        @foreach($itemsWithUploads as $i)
                                            @if($i['require_air_ticket'])
                                                <div class="col-md-6">
                                                    <div class="card p-3 border border-dashed rounded-3 bg-light text-center h-100 position-relative custom-upload-card {{ $errors->has('items.'.$i['id'].'.air_ticket') ? 'is-invalid' : '' }}">
                                                        <div class="mb-2">
                                                            <i class="bi bi-airplane text-primary fs-3"></i>
                                                        </div>
                                                        <h6 class="fw-semibold text-dark mb-1 small">Air Ticket <span class="text-danger">*</span></h6>
                                                        <span class="text-muted d-block mb-2" style="font-size: 11px; line-height: 1.2;">For: <strong>{{ $i['title'] }}</strong></span>
                                                        <p class="text-muted small mb-2" style="font-size: 10px;">PDF, JPG, JPEG, PNG (Max 5MB)</p>
                                                        
                                                        @if($i['air_ticket_exists'])
                                                            <div class="small text-success mb-2"><i class="bi bi-check-circle-fill me-1"></i>Ticket already uploaded</div>
                                                        @endif
                                                        
                                                        <label class="btn btn-sm btn-outline-primary px-3 mb-0 mt-auto" style="cursor: pointer;">
                                                            <i class="bi bi-file-earmark-plus me-1"></i> Choose File
                                                            <input type="file" 
                                                                   name="items[{{ $i['id'] }}][air_ticket]" 
                                                                   class="d-none js-custom-file-input" 
                                                                   accept=".pdf,.jpg,.jpeg,.png" 
                                                                   {{ !$i['air_ticket_exists'] ? 'required' : '' }}>
                                                        </label>
                                                        <div class="js-file-selected-name text-success small fw-medium mt-2 d-none">
                                                            <i class="bi bi-check-circle-fill me-1"></i> <span>Selected file</span>
                                                        </div>
                                                        @error('items.'.$i['id'].'.air_ticket')
                                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                            @endif

                                            @if($i['require_hotel_booking'])
                                                <div class="col-md-6">
                                                    <div class="card p-3 border border-dashed rounded-3 bg-light text-center h-100 position-relative custom-upload-card {{ $errors->has('items.'.$i['id'].'.hotel_booking') ? 'is-invalid' : '' }}">
                                                        <div class="mb-2">
                                                            <i class="bi bi-building text-primary fs-3"></i>
                                                        </div>
                                                        <h6 class="fw-semibold text-dark mb-1 small">Hotel Booking <span class="text-danger">*</span></h6>
                                                        <span class="text-muted d-block mb-2" style="font-size: 11px; line-height: 1.2;">For: <strong>{{ $i['title'] }}</strong></span>
                                                        <p class="text-muted small mb-2" style="font-size: 10px;">PDF, JPG, JPEG, PNG (Max 5MB)</p>
                                                        
                                                        @if($i['hotel_booking_exists'])
                                                            <div class="small text-success mb-2"><i class="bi bi-check-circle-fill me-1"></i>Booking already uploaded</div>
                                                        @endif
                                                        
                                                        <label class="btn btn-sm btn-outline-primary px-3 mb-0 mt-auto" style="cursor: pointer;">
                                                            <i class="bi bi-file-earmark-plus me-1"></i> Choose File
                                                            <input type="file" 
                                                                   name="items[{{ $i['id'] }}][hotel_booking]" 
                                                                   class="d-none js-custom-file-input" 
                                                                   accept=".pdf,.jpg,.jpeg,.png" 
                                                                   {{ !$i['hotel_booking_exists'] ? 'required' : '' }}>
                                                        </label>
                                                        <div class="js-file-selected-name text-success small fw-medium mt-2 d-none">
                                                            <i class="bi bi-check-circle-fill me-1"></i> <span>Selected file</span>
                                                        </div>
                                                        @error('items.'.$i['id'].'.hotel_booking')
                                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                                        @enderror
                                                    </div>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card cart-summary-card border-0 shadow-sm rounded-4 sticky-top">
                            <div class="card-body p-4">
                                <h5 class="cart-summary-title">Order Summary</h5>

                                {{-- Grand Total (top) --}}
                                @php $rateMissing = $summary['total'] === null; @endphp
                                <div class="alert alert-warning small {{ $rateMissing ? '' : 'd-none' }}" id="cart-total-unavailable">
                                    The total cannot be shown, because your items are in different currencies and a currency rate is not available right now.
                                </div>
                                @if($summary['charge_inr'] === null)
                                    <div class="alert alert-warning small">{{ \Modules\Shared\Currency\RateUnavailable::MESSAGE }} You cannot check out until then.</div>
                                @endif
                                <div class="cart-summary-grand cart-summary-grand--top mb-3 {{ $rateMissing ? 'd-none' : '' }}" id="cart-summary-grand-top">
                                    <div class="cart-summary-line">
                                        <span class="cart-summary-line__label">Grand Total{{ $summary['is_mixed'] ? ' (INR)' : '' }}</span>
                                        <span class="cart-summary-line__value">
                                        @include('frontend.partials.hk-price', [
                                            'decimals' => 2,
                                            'amount' => $summary['total'] ?? 0,
                                            'currencyCode' => $summary['currency_code'],
                                            'symbol' => $summary['currency_symbol'],
                                            'class' => 'd-inline',
                                            'id' => 'cart-order-total-top',
                                            'tag' => 'span',
                                            'noConvert' => $summary['is_mixed'],
                                        ])
                                        </span>
                                    </div>
                                </div>

                                {{-- Per-item breakdown: route cost, cars, add-ons (rendered by cart-points.js) --}}
                                <div class="cart-summary-items mb-2 pb-2 border-bottom" id="cart-sidebar-items">
                                </div>

                                <div class="cart-summary-totals {{ $rateMissing ? 'd-none' : '' }}" id="cart-summary-totals">
                                    {{-- HKD (HolidayKart Discount) --}}
                                    <div class="cart-summary-line text-success d-none" id="cart-sidebar-hkd-row">
                                        <span class="cart-summary-line__label">HKD (HolidayKart Discount)</span>
                                        <span class="cart-summary-line__value">
                                            −@include('frontend.partials.hk-price', [
                                                'decimals' => 2,
                                                'amount' => 0,
                                                'currencyCode' => $summary['currency_code'],
                                                'symbol' => $summary['currency_symbol'],
                                                'class' => 'd-inline text-success',
                                                'id' => 'cart-sidebar-hkd',
                                                'tag' => 'span',
                                                'noConvert' => $summary['is_mixed'],
                                            ])
                                        </span>
                                    </div>

                                    {{-- Subtotal --}}
                                    <div class="cart-summary-line" id="cart-sidebar-subtotal-row">
                                        <span class="cart-summary-line__label">Subtotal</span>
                                        <span class="cart-summary-line__value">
                                            @include('frontend.partials.hk-price', [
                                                'decimals' => 2,
                                                'amount' => 0,
                                                'currencyCode' => $summary['currency_code'],
                                                'symbol' => $summary['currency_symbol'],
                                                'class' => 'd-inline',
                                                'id' => 'cart-sidebar-subtotal',
                                                'tag' => 'span',
                                                'noConvert' => $summary['is_mixed'],
                                            ])
                                        </span>
                                    </div>

                                    {{-- Tax (hover the row to see tax names & percentages) --}}
                                    <div class="small fw-semibold text-muted mb-1 d-none" id="cart-sidebar-tax-heading">Taxes</div>
                                    <div id="cart-sidebar-tax-lines" class="{{ $summary['has_tax'] ? '' : 'd-none' }}"></div>

                                    @if($cartIsTransfersOnly)
                                    <div class="cart-included-note" id="cart-sidebar-tax-included-note">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>All taxes and fees included</span>
                                    </div>
                                    @endif

                                    <div class="cart-summary-line text-success d-none" id="cart-sidebar-discount-row">
                                        <span class="cart-summary-line__label">Discount</span>
                                        <span class="cart-summary-line__value">
                                            −@include('frontend.partials.hk-price', [
                                                'decimals' => 2,
                                                'amount' => 0,
                                                'currencyCode' => $summary['currency_code'],
                                                'symbol' => $summary['currency_symbol'],
                                                'class' => 'd-inline text-success',
                                                'id' => 'cart-sidebar-discount',
                                                'tag' => 'span',
                                                'noConvert' => $summary['is_mixed'],
                                            ])
                                        </span>
                                    </div>

                                    <!-- Coupon Section (plain, no box) -->
                                    <div class="cart-coupon-section mt-2 mb-1">
                                        <label class="form-label small fw-semibold text-dark mb-1">Have a coupon?</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="coupon_code" id="coupon-code-input" class="form-control" placeholder="Enter coupon code" value="{{ old('coupon_code') }}">
                                            <button class="btn btn-primary btn-sm" type="button" id="apply-coupon-btn">Apply</button>
                                        </div>
                                        <div id="coupon-message" class="small mt-2 {{ $errors->has('coupon_code') ? 'text-danger' : 'd-none' }}">
                                            @if($errors->has('coupon_code'))
                                                {{ $errors->first('coupon_code') }}
                                            @endif
                                        </div>
                                    </div>

                                </div>

                                @php
                                    $cartTermsEnabled = (bool) \App\Models\Setting::get('cart_terms_enabled', true);
                                    $cartTermsLabelDefault = 'I agree to the Terms & Conditions and Privacy policy';
                                    $cartTermsLabel = trim((string) \App\Models\Setting::get('cart_terms_label', $cartTermsLabelDefault));
                                    // Older installs stored the short label in DB; upgrade it when unchanged.
                                    if ($cartTermsLabel === '' || $cartTermsLabel === 'I agree to the Terms & Conditions') {
                                        $cartTermsLabel = $cartTermsLabelDefault;
                                    }
                                    $cartTermsText = trim((string) \App\Models\Setting::get('cart_terms_text', ''));
                                    $cartTermsLabelHtml = e($cartTermsLabel);
                                    if ($cartTermsText !== '') {
                                        $linked = preg_replace(
                                            '/(Terms\s*(?:&|&amp;)\s*Conditions)/i',
                                            '<a href="#" class="cart-terms-link" id="cart-terms-open-link">$1</a>',
                                            $cartTermsLabelHtml,
                                            1
                                        );
                                        if ($linked !== null && $linked !== $cartTermsLabelHtml) {
                                            $cartTermsLabelHtml = $linked;
                                        } else {
                                            $cartTermsLabelHtml .= ' <a href="#" class="cart-terms-link" id="cart-terms-open-link">Terms &amp; Conditions</a>';
                                        }
                                    }
                                @endphp
                                @if($cartTermsEnabled)
                                    <div class="cart-terms-box mb-3">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input @error('accept_terms') is-invalid @enderror"
                                                type="checkbox"
                                                name="accept_terms"
                                                value="1"
                                                id="accept_terms"
                                                {{ old('accept_terms') ? 'checked' : '' }}
                                                required>
                                            <label class="form-check-label small" for="accept_terms">
                                                {!! $cartTermsLabelHtml !!}
                                            </label>
                                            @error('accept_terms')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                @endif

                                <button type="submit" class="primary-btn1 w-100">
                                    @if(\App\Services\RazorpayService::isEnabled())
                                        <span>Pay &amp; Confirm Booking</span>
                                        <span>Pay &amp; Confirm Booking</span>
                                    @else
                                        <span>Save Booking</span>
                                        <span>Save Booking</span>
                                    @endif
                                </button>
                                <p class="small text-muted text-center mt-3 mb-0">
                                    @if(\App\Services\RazorpayService::isEnabled())
                                        You will complete secure payment via Razorpay. Bookings are confirmed after successful payment.
                                    @else
                                        The booking is saved as pending. It is confirmed after payment.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>
</div>

@if(!empty($cart))
<div class="custom-confirm-modal-backdrop" id="delete-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="delete-confirm-modal-title" aria-hidden="true">
    <div class="custom-confirm-modal-box">
        <div class="custom-confirm-modal-icon">
            <i class="bi bi-trash-fill text-danger"></i>
        </div>
        <h4 class="custom-confirm-modal-title" id="delete-confirm-modal-title">Remove item?</h4>
        <p class="custom-confirm-modal-text">Are you sure you want to remove this service from your cart?</p>
        <div class="custom-confirm-modal-actions">
            <button type="button" class="btn btn-light" id="confirm-modal-cancel">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirm-modal-proceed">Remove</button>
        </div>
    </div>
</div>

@if(!empty($cartTermsEnabled) && $cartTermsText !== '')
@php
    $cartTermsAllowedTags = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><h5><span><div>';
    if (preg_match('/<\/?[a-z][\s\S]*>/i', $cartTermsText)) {
        $cartTermsHtml = strip_tags($cartTermsText, $cartTermsAllowedTags);
    } else {
        $cartTermsHtml = nl2br(e($cartTermsText));
    }
@endphp
<div class="custom-confirm-modal-backdrop cart-terms-modal-backdrop" id="cart-terms-modal" role="dialog" aria-modal="true" aria-labelledby="cart-terms-modal-title" aria-hidden="true">
    <div class="custom-confirm-modal-box cart-terms-modal-box">
        <h4 class="custom-confirm-modal-title" id="cart-terms-modal-title">Terms &amp; Conditions</h4>
        <div class="cart-terms-modal-body">{!! $cartTermsHtml !!}</div>
        <div class="custom-confirm-modal-actions">
            <button type="button" class="btn btn-primary" id="cart-terms-modal-close">Close</button>
        </div>
    </div>
</div>
@endif
@endif
@endsection

@section('scripts')
@if(!empty($cart))
@php
    $cartActivityConfig = [
        'catalogs' => $activityCatalogs ?? [],
        'hasActivityVehicles' => isset($activityVehicles) && $activityVehicles->isNotEmpty(),
        'quoteUrl' => route('cart.quote-activity'),
        'markupPercent' => (float) \App\Models\Setting::get('customer_price_markup_percent', 4),
    ];
    $cartTotalsConfig = [
        'currencyCode' => $summary['currency_code'],
        'currencySymbol' => $summary['currency_symbol'],
        'transfersOnly' => $cartIsTransfersOnly,
        'hasTax' => $summary['has_tax'],
        'validateCouponUrl' => route('cart.validate-coupon'),
    ];
@endphp
<script>
window.CART_ACTIVITY = @json($cartActivityConfig);
window.CART_POINTS = @json($cartTotalsConfig);
</script>
<script src="{{ asset('js/first-invalid-field.js') }}"></script>
<script src="{{ asset('assets/js/gst-tax.js') }}?v=9"></script>
<script src="{{ asset('assets/js/cart-activity.js') }}?v=24"></script>
<script src="{{ asset('assets/js/cart-total.js') }}?v=1"></script>
<script src="{{ asset('assets/js/cart-points.js') }}?v=30"></script>
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/intlTelInput.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/intl-tel-input@19.5.6/build/js/utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var checkoutForm = document.getElementById('cart-checkout-form');
    var displayCurrencyField = document.getElementById('cart-display-currency');
    function syncCheckoutCurrency() {
        if (displayCurrencyField && window.hkCurrency && window.hkCurrency.getActive) {
            displayCurrencyField.value = window.hkCurrency.getActive();
        }
    }
    syncCheckoutCurrency();
    if (window.hkCurrency && window.hkCurrency.refresh) {
        window.hkCurrency.refresh();
    }
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', syncCheckoutCurrency);
    }

    // Phone input with country code selector (default +91)
    var itiPairs = [];
    function initIti(input) {
        if (!input || !window.intlTelInput) return null;
        var iti = window.intlTelInput(input, {
            initialCountry: 'in',
            separateDialCode: true,
            nationalMode: true,
            preferredCountries: ['in', 'th', 'ae', 'sg', 'my', 'gb', 'us', 'au'],
        });

        var existing = (input.value || '').trim();
        if (existing) {
            try { iti.setNumber(existing); } catch (e) {}
        }

        return iti;
    }

    document.querySelectorAll('.js-intl-phone').forEach(function (input) {
        var iti = initIti(input);
        itiPairs.push({ input: input, iti: iti });
    });

    function syncPhonesToE164() {
        itiPairs.forEach(function (pair) {
            if (!pair.iti) return;
            try {
                var number = pair.iti.getNumber();
                if (number) pair.input.value = number;
            } catch (e) {}
        });
    }

    if (checkoutForm) {
        checkoutForm.addEventListener('submit', syncPhonesToE164);
    }

    var contactFieldsWrap = document.querySelector('.cart-contact-fields');
    var contactModeInputs = document.querySelectorAll('.js-contact-info-mode');
    var itemContactBlocks = document.querySelectorAll('.cart-item-contact-fields');

    function getContactMode() {
        var checked = document.querySelector('input[name="contact_info_mode"]:checked');
        return checked ? checked.value : 'same';
    }

    function setRequired(inputs, required) {
        inputs.forEach(function(input) {
            if (required) {
                input.setAttribute('required', 'required');
            } else {
                input.removeAttribute('required');
            }
        });
    }

    function updateContactFields() {
        var differentMode = getContactMode() === 'different';

        if (contactFieldsWrap) {
            var showMainFields = !differentMode;
            contactFieldsWrap.classList.toggle('d-none', !showMainFields);
            setRequired(contactFieldsWrap.querySelectorAll('.cart-contact-input'), showMainFields);
        }

        itemContactBlocks.forEach(function(block) {
            var showItemFields = differentMode;
            block.classList.toggle('d-none', !showItemFields);
            setRequired(block.querySelectorAll('.cart-item-contact-input'), showItemFields);
        });
    }

    contactModeInputs.forEach(function(input) {
        input.addEventListener('change', updateContactFields);
    });

    updateContactFields();

    function formatTimeLabel(value) {
        if (!value) {
            return '—';
        }
        var parts = value.split(':');
        if (parts.length < 2) {
            return value;
        }
        var hours = parseInt(parts[0], 10);
        var minutes = parts[1];
        var period = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12;
        if (hours === 0) {
            hours = 12;
        }
        return hours + ':' + minutes + ' ' + period;
    }

    document.querySelectorAll('.js-cart-item-time-input').forEach(function(input) {
        input.addEventListener('change', function() {
            if (input.classList.contains('cart-time-slot-radio')) {
                var group = input.closest('.cart-time-slot-group');
                if (group) {
                    group.querySelectorAll('.cart-time-slot-btn').forEach(function(btn) {
                        var radio = btn.querySelector('.cart-time-slot-radio');
                        btn.classList.toggle('is-selected', !!(radio && radio.checked));
                    });
                }
            }
            var card = input.closest('[id^="cart-item-"]');
            if (!card) {
                return;
            }
            var label = card.querySelector('.js-cart-item-time-label');
            if (label) {
                label.textContent = formatTimeLabel(input.value);
            }
        });
    });

    var deleteModal = document.getElementById('delete-confirm-modal');
    var confirmProceedBtn = document.getElementById('confirm-modal-proceed');
    var confirmCancelBtn = document.getElementById('confirm-modal-cancel');
    var pendingRemoveBtn = null;
    var modalAbortController = null;

    function closeDeleteModal() {
        if (!deleteModal) {
            return;
        }
        deleteModal.classList.remove('show');
        deleteModal.setAttribute('aria-hidden', 'true');
        pendingRemoveBtn = null;
        if (modalAbortController) {
            modalAbortController.abort();
            modalAbortController = null;
        }
    }

    function removeCartItem(btn) {
        var row = btn.closest('.card');
        var actionUrl = btn.getAttribute('data-action');
        var itemId = btn.getAttribute('data-id');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (!csrfMeta) {
            return;
        }

        var formData = new FormData();
        formData.append('id', itemId);
        formData.append('_token', csrfMeta.getAttribute('content'));

        fetch(actionUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.success) {
                if (row) {
                    row.remove();
                }

                var badge = document.querySelector('.cart-count-badge');
                if (badge) {
                    if (data.cart_count > 0) {
                        badge.textContent = data.cart_count;
                    } else {
                        badge.classList.add('d-none');
                    }
                }
                location.reload();
            }
        });
    }

    function openDeleteModal(btn) {
        if (!deleteModal || !confirmProceedBtn || !confirmCancelBtn) {
            return;
        }

        if (modalAbortController) {
            modalAbortController.abort();
        }
        modalAbortController = new AbortController();
        var signal = modalAbortController.signal;

        pendingRemoveBtn = btn;

        confirmProceedBtn.addEventListener('click', function onProceed() {
            var activeBtn = pendingRemoveBtn;
            closeDeleteModal();
            if (activeBtn) {
                removeCartItem(activeBtn);
            }
        }, { signal: signal, once: true });

        confirmCancelBtn.addEventListener('click', closeDeleteModal, { signal: signal });

        deleteModal.addEventListener('click', function onBackdropClick(e) {
            if (e.target === deleteModal) {
                closeDeleteModal();
            }
        }, { signal: signal });

        deleteModal.classList.add('show');
        deleteModal.setAttribute('aria-hidden', 'false');
        confirmCancelBtn.focus();
    }

    document.querySelectorAll('.js-remove-item-btn').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            openDeleteModal(btn);
        });
    });

    var termsModal = document.getElementById('cart-terms-modal');
    var termsOpenLink = document.getElementById('cart-terms-open-link');
    var termsCloseBtn = document.getElementById('cart-terms-modal-close');

    function closeTermsModal() {
        if (!termsModal) return;
        termsModal.classList.remove('show');
        termsModal.setAttribute('aria-hidden', 'true');
    }

    function openTermsModal(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (!termsModal) return;
        termsModal.classList.add('show');
        termsModal.setAttribute('aria-hidden', 'false');
        if (termsCloseBtn) {
            termsCloseBtn.focus();
        }
    }

    if (termsOpenLink) {
        termsOpenLink.addEventListener('click', openTermsModal);
    }
    if (termsCloseBtn) {
        termsCloseBtn.addEventListener('click', closeTermsModal);
    }
    if (termsModal) {
        termsModal.addEventListener('click', function(e) {
            if (e.target === termsModal) {
                closeTermsModal();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && termsModal.classList.contains('show')) {
                closeTermsModal();
            }
        });
    }

    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('js-custom-file-input')) {
            var input = e.target;
            var file = input.files[0];
            var container = input.closest('.custom-upload-card');
            if (!container) return;
            var nameContainer = container.querySelector('.js-file-selected-name');
            
            if (file) {
                if (nameContainer) {
                    nameContainer.querySelector('span').textContent = file.name;
                    nameContainer.classList.remove('d-none');
                }
                container.classList.add('bg-success-subtle');
                container.style.borderColor = '#10b981';
            } else {
                if (nameContainer) {
                    nameContainer.classList.add('d-none');
                }
                container.classList.remove('bg-success-subtle');
                container.style.borderColor = '';
            }
        }
    });
});
</script>
@endif
@endsection
