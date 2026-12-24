@extends('layouts.frontend')

@section('body_class', 'transfer-page')
@section('title', 'Book Airport Transfer - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.5">
@endsection

@section('content')
@php
    $minTravelDate = $minTravelDate ?? \App\Support\TransferBookingRules::minTravelDateString();
    $travelDateClosedMessage = \App\Support\TransferBookingRules::dateClosedMessage();
    $minTravelDateLabel = \Carbon\Carbon::parse($minTravelDate)->format('d/m/Y');
@endphp
<div class="transfer-booking-page">
    <div class="breadcrumb-section four">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('transfer') }}">Transfers</a></li>
                    <li>Book</li>
                </ul>
                <h1>{{ App\Models\Setting::get('transfer_page_title', 'Book Your Transfer') }}</h1>
                <p class="banner-subtitle">
                    @if(!empty($selectedRoute))
                    Complete your booking for <span class="booking-name-highlight">{{ $selectedRoute->title }}</span>.
                    @else
                    {{ App\Models\Setting::get('transfer_page_subtitle', 'Select pickup & drop-off spots, and upload your air ticket. The transfer is confirmed after payment.') }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="transfer-booking-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    @if($errors->any())
                    <div class="alert alert-danger mb-4">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                    @endif
                    @if(!empty($travelDateError) && !$errors->has('travel_date'))
                    <div class="alert alert-warning mb-4">{{ $travelDateError }}</div>
                    @endif

                    <form action="{{ route('transfer.submit') }}" method="POST" enctype="multipart/form-data" id="transfer-booking-form"
                          data-advance-restriction="{{ $transferAdvanceRestriction ? '1' : '0' }}"
                          data-route-category="{{ $routeCategory }}"
                          data-currency-code="{{ $selectedRoute?->currencyCode() ?? 'THB' }}"
                          data-currency-symbol="{{ $selectedRoute?->currencySymbol() ?? '฿' }}"
                          data-price-markup="{{ App\Models\Setting::get('transfer_price_markup_percent', 15) }}">
                        @csrf
                        <input type="hidden" name="display_currency_code" value="{{ $selectedRoute?->currencyCode() ?? 'THB' }}">
                        @if(!empty($selectedRoute))
                        <input type="hidden" name="transfer_route_id" value="{{ $selectedRoute->id }}">
                        <input type="hidden" name="pickup_spot_id" value="{{ $selectedRoute->pickup_spot_id }}">
                        @if($routeCategory !== 'intercity')
                        <input type="hidden" name="pickup_custom" value="{{ $selectedRoute->pickup_label }}">
                        @endif
                        <input type="hidden" name="dropoff_spot_id" value="{{ $selectedRoute->dropoff_spot_id }}">
                        @if($routeCategory !== 'intercity')
                        <input type="hidden" name="dropoff_custom" value="{{ $selectedRoute->dropoff_label }}">
                        @endif
                        @endif

                        {{-- Hidden inputs for quantities of each vehicle type --}}
                        @foreach($transportTypes as $type)
                        <input type="hidden" name="vehicles[{{ $type['type'] }}]" id="vehicle-qty-{{ $type['type'] }}" value="0" class="qty-input">
                        @endforeach

                        {{-- Hidden inputs for quantities of each specific vehicle card (prevents pricing mismatch when multiple vehicles share a type) --}}
                        @foreach($vehiclesList as $vehicle)
                        <input type="hidden" name="vehicles_by_id[{{ $vehicle->id }}]" id="vehicle-id-qty-{{ $vehicle->id }}" value="0" class="qty-input-id">
                        @endforeach

                        <div class="row g-4">
                            <div class="col-lg-8">
                                @php
                                    $gallery = [];
                                    if (!empty($selectedRoute) && is_array($selectedRoute->gallery_images)) {
                                        $gallery = array_values(array_filter($selectedRoute->gallery_images));
                                    }
                                    
                                    // Default to premium car photos if gallery is empty (e.g. for general transfer or unconfigured routes)
                                    if (empty($gallery)) {
                                        $gallery = [
                                            \App\Models\Setting::get('transfer_default_gallery_1', 'assets/img/transfer/car_gallery_1.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_2', 'assets/img/transfer/car_gallery_2.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_3', 'assets/img/transfer/car_gallery_3.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_4', 'assets/img/transfer/car_gallery_4.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_5', 'assets/img/transfer/car_gallery_5.png'),
                                        ];
                                    }
                                    
                                    // Default placeholders if gallery has fewer than 5 images
                                    if (count($gallery) < 5) {
                                        $defaults = [
                                            \App\Models\Setting::get('transfer_default_gallery_1', 'assets/img/transfer/car_gallery_1.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_2', 'assets/img/transfer/car_gallery_2.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_3', 'assets/img/transfer/car_gallery_3.png'),
                                            \App\Models\Setting::get('transfer_default_gallery_4', 'assets/img/transfer/car_gallery_4.png'),
                                        ];
                                        while (count($gallery) < 5) {
                                            $gallery[] = $defaults[count($gallery) % 4];
                                        }
                                    }
                                @endphp

                                <div class="gyg-image-grid-wrap mb-4">
                                    {{-- Photo Grid --}}
                                    <div class="gyg-image-grid">
                                        <a href="{{ asset($gallery[0]) }}" class="gyg-grid-main" data-fancybox="route-gallery">
                                            <img src="{{ asset($gallery[0]) }}" alt="Route/Car Gallery Image 1" style="border-radius: 12px 0 0 12px; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[1]) }}" class="gyg-grid-sub" data-fancybox="route-gallery">
                                            <img src="{{ asset($gallery[1]) }}" alt="Route/Car Gallery Image 2" style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[2]) }}" class="gyg-grid-sub" data-fancybox="route-gallery">
                                            <img src="{{ asset($gallery[2]) }}" alt="Route/Car Gallery Image 3" style="border-radius: 0 12px 0 0; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[3]) }}" class="gyg-grid-sub" data-fancybox="route-gallery">
                                            <img src="{{ asset($gallery[3]) }}" alt="Route/Car Gallery Image 4" style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[4]) }}" class="gyg-grid-sub" data-fancybox="route-gallery">
                                            <img src="{{ asset($gallery[4]) }}" alt="Route/Car Gallery Image 5" style="border-radius: 0 0 12px 0; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        
                                        {{-- Hidden extra images for lightbox slider --}}
                                        @for($i = 5; $i < count($gallery); $i++)
                                            <a href="{{ asset($gallery[$i]) }}" data-fancybox="route-gallery" class="d-none"></a>
                                        @endfor

                                        <button type="button" class="gyg-view-all-btn" onclick="triggerGygGallery(event)">
                                            <i class="bi bi-grid-3x3-gap-fill"></i> View all photos
                                        </button>
                                    </div>
                                </div>

                                @include('frontend.partials.transfer-book-form')
                            </div>
                            <div class="col-lg-4">
                                <div class="gyg-sidebar-card" style="position: sticky; top: 100px;">
                                    @php
                                        $lowestPrice = $vehiclesList->min('price') ?: 1150;
                                    @endphp
                                    <div class="gyg-sidebar-from-price">From</div>
                                    <div class="gyg-sidebar-price-row">
                                        @include('frontend.partials.hk-price', ['amount' => $lowestPrice, 'currencyCode' => $selectedRoute?->currencyCode() ?? 'THB', 'symbol' => $selectedRoute?->currencySymbol() ?? '฿', 'class' => 'gyg-sidebar-price'])
                                        <span class="gyg-sidebar-price-label">per vehicle</span>
                                    </div>

                                    <!-- Travel Date Selector -->
                                    <div class="form-inner mb-3">
                                        <label class="search-field-title fw-bold text-dark mb-1"><i class="bi bi-calendar3 me-2 text-primary"></i>Travel Date <span class="text-danger">*</span></label>
                                        <input type="date"
                                               name="travel_date"
                                               class="transfer-travel-date-input form-control rounded-3 @error('travel_date') is-invalid @enderror"
                                               required
                                               min="{{ $minTravelDate }}"
                                               value="{{ old('travel_date', $travelDate ?? '') }}"
                                               data-closed-message="{{ $travelDateClosedMessage }}"
                                               data-min-date-label="{{ $minTravelDateLabel }}"
                                               style="height: 45px;">
                                        @error('travel_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <p class="small text-danger mb-0 mt-1 transfer-date-inline-error d-none" role="alert"></p>
                                    </div>

                                     <!-- Passengers breakdown counter dropdown -->
                                     <div class="mb-4 position-relative">
                                         <label class="search-field-title fw-bold text-dark mb-1"><i class="bi bi-people me-2 text-primary"></i>Passengers <span class="text-danger">*</span></label>
                                         
                                         <!-- Dropdown Toggle Button -->
                                         <button type="button" class="form-control rounded-3 text-start bg-white d-flex align-items-center justify-content-between @error('passengers') is-invalid @enderror" id="passenger-dropdown-trigger" style="height: 45px; cursor: pointer; border: 1px solid #cbd5e1;">
                                             <span id="passenger-dropdown-label" class="text-dark small fw-medium">Loading...</span>
                                             <i class="bi bi-chevron-down text-muted"></i>
                                         </button>
                                         
                                         <input type="hidden" name="passengers" id="passengers-count-input" class="transfer-passengers-input" value="{{ old('passengers', $passengers) }}">

                                         @php
                                             $initAdults = (int) old('adults', $adults ?? 1);
                                             $initChildren = (int) old('children', $children ?? 0);
                                             $initInfants = (int) old('infants', $infants ?? 0);
                                         @endphp

                                         <!-- Dropdown Menu Content -->
                                         <div class="passenger-dropdown-menu shadow-lg border rounded-3 p-3 bg-white d-none position-absolute w-100" style="z-index: 1050; top: 78px; left: 0; min-width: 250px;">
                                             <!-- Adults counter -->
                                             <div class="d-flex align-items-center justify-content-between mb-3">
                                                 <div class="d-flex flex-column">
                                                     <span class="text-dark fw-semibold small" style="line-height: 1.2;">Adults</span>
                                                     <span class="text-muted" style="font-size: 11px;">Age 12+</span>
                                                 </div>
                                                 <div class="d-flex align-items-center gap-2">
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="minus" aria-label="Decrease Adults" {{ $initAdults <= 1 ? 'disabled' : '' }}>−</button>
                                                     <span class="passengers-counter-value" id="adults-display-value">{{ $initAdults }}</span>
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="plus" aria-label="Increase Adults" {{ $initAdults >= 30 ? 'disabled' : '' }}>+</button>
                                                     <input type="hidden" name="adults" id="adults-count-input" value="{{ $initAdults }}">
                                                 </div>
                                             </div>

                                             <!-- Children counter -->
                                             <div class="d-flex align-items-center justify-content-between mb-3">
                                                 <div class="d-flex flex-column">
                                                     <span class="text-dark fw-semibold small" style="line-height: 1.2;">Children</span>
                                                     <span class="text-muted" style="font-size: 11px;">Age 2-11 yrs</span>
                                                 </div>
                                                 <div class="d-flex align-items-center gap-2">
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="minus" aria-label="Decrease Children" {{ $initChildren <= 0 ? 'disabled' : '' }}>−</button>
                                                     <span class="passengers-counter-value" id="children-display-value">{{ $initChildren }}</span>
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="plus" aria-label="Increase Children" {{ $initChildren >= 30 ? 'disabled' : '' }}>+</button>
                                                     <input type="hidden" name="children" id="children-count-input" value="{{ $initChildren }}">
                                                 </div>
                                             </div>

                                             <!-- Infants counter -->
                                             <div class="d-flex align-items-center justify-content-between mb-2">
                                                 <div class="d-flex flex-column">
                                                     <span class="text-dark fw-semibold small" style="line-height: 1.2;">Infants</span>
                                                     <span class="text-muted" style="font-size: 11px;">Age 0-2 yrs</span>
                                                 </div>
                                                 <div class="d-flex align-items-center gap-2">
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="minus" aria-label="Decrease Infants" {{ $initInfants <= 0 ? 'disabled' : '' }}>−</button>
                                                     <span class="passengers-counter-value" id="infants-display-value">{{ $initInfants }}</span>
                                                     <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="plus" aria-label="Increase Infants" {{ $initInfants >= 30 ? 'disabled' : '' }}>+</button>
                                                     <input type="hidden" name="infants" id="infants-count-input" value="{{ $initInfants }}">
                                                 </div>
                                             </div>
                                             
                                             <!-- Apply button -->
                                             <div class="text-end border-top pt-2 mt-2">
                                                 <button type="button" class="btn btn-primary btn-sm rounded-2 px-3 fw-bold" id="passenger-dropdown-close" style="font-size: 12px; height: auto; padding: 5px 10px;">Apply</button>
                                             </div>
                                         </div>
                                     </div>

                                    <!-- Selected Vehicle & Price Summary -->
                                    <div class="gyg-sidebar-summary-box border-top pt-3 mt-3 d-none" id="gyg-sidebar-summary-box">
                                        <h5 class="fw-bold text-dark mb-3" style="font-size: 16px;"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Selected Option</h5>
                                        <div class="summary-details mb-3">
                                            <div id="summary-vehicle-breakdown" class="mb-2"></div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span class="text-muted small">Travel Date:</span>
                                                <span class="text-dark fw-semibold small" id="summary-travel-date">-</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2 {{ empty($routeTaxes) || $routeTaxes->isEmpty() ? 'd-none' : '' }}" id="summary-subtotal-row">
                                                <span class="text-muted small">Subtotal:</span>
                                                <span class="text-dark fw-semibold small hk-price" id="summary-subtotal-price" data-hk-price="0" data-hk-currency="{{ $selectedRoute?->currencyCode() ?? 'THB' }}">{{ $selectedRoute?->currencySymbol() ?? '฿' }} 0</span>
                                            </div>
                                            <div id="summary-tax-lines"></div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-2">
                                            <span class="fw-bold text-dark" style="font-size: 16px;">Total Price:</span>
                                            <span class="fw-bold text-primary hk-price" style="font-size: 24px;" id="summary-total-price-val" data-hk-price="0" data-hk-currency="{{ $selectedRoute?->currencyCode() ?? 'THB' }}" data-hk-original-display="{{ $selectedRoute?->currencySymbol() ?? '฿' }} 0">{{ $selectedRoute?->currencySymbol() ?? '฿' }} 0</span>
                                        </div>
                                    </div>

                                    <div class="gyg-sidebar-summary-placeholder border-top pt-3 mt-3 text-center" id="gyg-sidebar-summary-placeholder">
                                        <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1 text-warning"></i>Select vehicles and quantities to view pricing summary.</p>
                                    </div>

                                    <!-- Trust & Benefits badges -->
                                    <div class="border-top pt-3">
                                        <div class="gyg-benefit-badge">
                                            <i class="bi bi-check-circle"></i>
                                            <div>
                                                <div class="gyg-benefit-title">{{ App\Models\Setting::get('transfer_sidebar_cancel_title', 'Free cancellation') }}</div>
                                                <div class="gyg-benefit-desc">{{ App\Models\Setting::get('transfer_sidebar_cancel_desc', 'Cancel up to 24 hours in advance for a full refund') }}</div>
                                            </div>
                                        </div>
                                        <div class="gyg-benefit-badge">
                                            <i class="bi bi-calendar-check"></i>
                                            <div>
                                                <div class="gyg-benefit-title">{{ App\Models\Setting::get('transfer_sidebar_reserve_title', 'Reserve now & pay later') }}</div>
                                                <div class="gyg-benefit-desc">{{ App\Models\Setting::get('transfer_sidebar_reserve_desc', 'Keep your travel plans flexible — book your spot and pay nothing today.') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
    @include('frontend.partials.transfer-scripts')
@endsection
