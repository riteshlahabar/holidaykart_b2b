@php
    $initAdults = (int) old('adults', 1);
    $initChildren = (int) old('children', 0);
    $initInfants = (int) old('infants', 0);
    $sicRouteCount = count($package->sicRoutes());
    $pvtRouteCount = count($package->pvtRoutes());
    $sicShowsFrom = $sicRouteCount > 1;
    $fromPrice = $package->customerDisplayPrice($defaultServiceMode);
    $offersTicketOnly = $package->offersTicketOnlyBooking();
    $showFromLabel = $offersBoth
        || ($isPvt && !$isSic && $pvtRouteCount > 0)
        || ($isSic && !$isPvt && $sicShowsFrom);
@endphp

<div class="gyg-sidebar-card" style="position: sticky; top: 100px;">
    @if($showFromLabel && !$offersTicketOnly)
    <div class="gyg-sidebar-from-price">From</div>
    @endif
    <div class="gyg-sidebar-price-row {{ $offersTicketOnly ? 'd-none' : '' }}" id="activity-sidebar-price-row">
        @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $fromPrice, 'class' => 'gyg-sidebar-price', 'id' => 'activity-sidebar-from-price'])
        <span class="gyg-sidebar-price-label">per person</span>
    </div>

    <div class="form-inner mb-3">
        <label class="search-field-title fw-bold text-dark mb-1"><i class="bi bi-calendar3 me-2 text-primary"></i>Travel Date <span class="text-danger">*</span></label>
        <input type="date" name="travel_date" id="activity-travel-date" class="form-control rounded-3" required min="{{ \Modules\Shared\Support\IndianDate::today()->toDateString() }}" value="{{ old('travel_date') }}" style="height: 45px;">
    </div>

    <div class="mb-3 position-relative">
        <label class="search-field-title fw-bold text-dark mb-1"><i class="bi bi-people me-2 text-primary"></i>Passengers <span class="text-danger">*</span></label>
        <button type="button" class="form-control rounded-3 text-start bg-white d-flex align-items-center justify-content-between" id="passenger-dropdown-trigger" style="height: 45px; cursor: pointer; border: 1px solid #cbd5e1;">
            <span id="passenger-dropdown-label" class="text-dark small fw-medium">1 Adult</span>
            <i class="bi bi-chevron-down text-muted"></i>
        </button>
        <input type="hidden" name="persons" class="package-persons-input" value="{{ $initAdults + $initChildren + $initInfants }}">

        <div class="passenger-dropdown-menu shadow-lg border rounded-3 p-3 bg-white d-none position-absolute w-100" style="z-index: 1050; top: 78px; left: 0; min-width: 250px;">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex flex-column">
                    <span class="text-dark fw-semibold small" style="line-height: 1.2;">Adults</span>
                    <span class="text-muted" style="font-size: 11px;">Age 12+</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="minus" {{ $initAdults <= 1 ? 'disabled' : '' }}>−</button>
                    <span class="passengers-counter-value" id="adults-display-value">{{ $initAdults }}</span>
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="adults" data-action="plus" {{ $initAdults >= 30 ? 'disabled' : '' }}>+</button>
                    <input type="hidden" name="adults" id="adults-count-input" value="{{ $initAdults }}">
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="d-flex flex-column">
                    <span class="text-dark fw-semibold small" style="line-height: 1.2;">Children</span>
                    <span class="text-muted" style="font-size: 11px;">Age 2-11 yrs</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="minus" {{ $initChildren <= 0 ? 'disabled' : '' }}>−</button>
                    <span class="passengers-counter-value" id="children-display-value">{{ $initChildren }}</span>
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="children" data-action="plus" {{ $initChildren >= 30 ? 'disabled' : '' }}>+</button>
                    <input type="hidden" name="children" id="children-count-input" value="{{ $initChildren }}">
                </div>
            </div>
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="d-flex flex-column">
                    <span class="text-dark fw-semibold small" style="line-height: 1.2;">Infants</span>
                    <span class="text-muted" style="font-size: 11px;">Age 0-2 yrs</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="minus" {{ $initInfants <= 0 ? 'disabled' : '' }}>−</button>
                    <span class="passengers-counter-value" id="infants-display-value">{{ $initInfants }}</span>
                    <button type="button" class="passengers-counter-btn" data-passenger-stepper="infants" data-action="plus" {{ $initInfants >= 30 ? 'disabled' : '' }}>+</button>
                    <input type="hidden" name="infants" id="infants-count-input" value="{{ $initInfants }}">
                </div>
            </div>
            <div class="text-end border-top pt-2 mt-2">
                <button type="button" class="btn btn-primary btn-sm rounded-2 px-3 fw-bold" id="passenger-dropdown-close" style="font-size: 12px; height: auto; padding: 5px 10px;">Apply</button>
            </div>
        </div>
    </div>

    <div class="gyg-sidebar-summary-box border-top pt-3 mt-2" id="gyg-sidebar-summary-box">
        <h5 class="fw-bold text-dark mb-3" style="font-size: 16px;"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Selected Option</h5>
        <div class="summary-details mb-3">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Activity:</span>
                <span class="text-dark fw-bold small text-end" id="summary-activity-name">{{ Str::limit($package->title, 28) }}</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Option:</span>
                <span class="text-dark fw-semibold small text-end" id="summary-booking-type">{{ $defaultServiceMode === 'pvt' ? 'PVT Private' : 'SIC Shared' }}</span>
            </div>
            <div class="d-flex justify-content-between mb-2 d-none" id="summary-service-row">
                <span class="text-muted small">Service:</span>
                <span class="text-dark fw-semibold small" id="summary-service-mode">{{ $defaultServiceMode === 'pvt' ? 'PVT Private' : 'SIC Shared' }}</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Route:</span>
                <span class="text-dark fw-semibold small text-end" id="summary-route-name">-</span>
            </div>
            <div class="d-flex justify-content-between mb-2 d-none" id="summary-vehicle-row">
                <span class="text-muted small">Vehicle:</span>
                <span class="text-dark fw-semibold small text-end" id="summary-vehicle-name">-</span>
            </div>
            <div class="d-flex justify-content-between mb-2 d-none" id="summary-vehicle-surcharge-row">
                <span class="text-muted small">Vehicle price:</span>
                @include('frontend.partials.hk-price', ['package' => $package, 'amount' => 0, 'class' => 'text-dark fw-semibold small', 'id' => 'summary-vehicle-surcharge'])
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Passengers:</span>
                <span class="text-dark fw-semibold small" id="summary-passengers">-</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted small">Travel Date:</span>
                <span class="text-dark fw-semibold small" id="summary-travel-date">-</span>
            </div>
            <div class="d-flex justify-content-between mb-2" id="summary-per-person-row">
                <span class="text-muted small">Per person:</span>
                @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $fromPrice, 'class' => 'text-dark fw-semibold small', 'id' => 'package-unit-price'])
            </div>
            <div class="d-flex justify-content-between mb-2 d-none" id="summary-subtotal-row">
                <span class="text-muted small">Subtotal (excl. tax):</span>
                @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $fromPrice, 'class' => 'text-dark fw-semibold small', 'id' => 'summary-subtotal-price'])
            </div>
            <div id="summary-tax-lines"></div>
        </div>
        <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-2">
            <span class="fw-bold text-dark" style="font-size: 16px;">Total Price:</span>
            @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $fromPrice, 'class' => 'fw-bold text-primary', 'id' => 'summary-total-price-val', 'tag' => 'span'])
        </div>
    </div>

    <div class="d-grid gap-2 mt-3">
        <button type="button" class="gyg-btn-continue w-100" id="btn-package-continue" style="border-radius: 8px;">Continue</button>
        <button type="button" class="gyg-btn-add-to-cart w-100" id="btn-package-add-to-cart" style="border-radius: 8px;">Add to Cart</button>
    </div>

    <div class="border-top pt-3 mt-3">
        <div class="gyg-benefit-badge">
            <i class="bi bi-check-circle"></i>
            <div>
                <div class="gyg-benefit-title">{{ \App\Models\Setting::get('transfer_sidebar_cancel_title', 'Free cancellation') }}</div>
                <div class="gyg-benefit-desc">{{ \App\Models\Setting::get('transfer_sidebar_cancel_desc', 'Cancel up to 24 hours in advance for a full refund') }}</div>
            </div>
        </div>
        <div class="gyg-benefit-badge">
            <i class="bi bi-calendar-check"></i>
            <div>
                <div class="gyg-benefit-title">{{ \App\Models\Setting::get('transfer_sidebar_reserve_title', 'Reserve now & pay later') }}</div>
                <div class="gyg-benefit-desc">{{ \App\Models\Setting::get('transfer_sidebar_reserve_desc', 'Keep your travel plans flexible — book your spot and pay nothing today.') }}</div>
            </div>
        </div>
    </div>
</div>
