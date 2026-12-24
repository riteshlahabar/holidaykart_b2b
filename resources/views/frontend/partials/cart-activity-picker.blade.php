@php
    $itemId = $item['id'];
    $catalog = $activityCatalogs[$itemId] ?? null;
    $selectedMode = old('items.'.$itemId.'.activity_service_mode', $item['activity_service_mode'] ?? '');
    if ($selectedMode === '' && !($catalog['offers_both'] ?? false)) {
        $selectedMode = ($item['pvt_route_count'] ?? 0) > 0 && ($item['sic_route_count'] ?? 0) === 0 ? 'pvt' : 'sic';
    }
    $selectedRouteIndex = (int) old('items.'.$itemId.'.activity_route_index', $item['activity_route_index'] ?? 0);
    $selectedSpots = old('items.'.$itemId.'.activity_spots', null);
    if ($selectedSpots === null) {
        $rawSpots = $item['activity_spots'] ?? '[]';
        $selectedSpots = is_string($rawSpots) ? (json_decode($rawSpots, true) ?: []) : (array) $rawSpots;
    }
    $currencyCode = $item['currency_code'] ?? 'INR';
    $currencySymbol = $item['currency_symbol'] ?? '₹';
    $selectedVehicleId = (int) old('items.'.$itemId.'.activity_vehicle_id', $item['activity_vehicle_id'] ?? 0);
    $selectedVehicleQty = (int) old('items.'.$itemId.'.activity_vehicle_qty', $item['activity_vehicle_qty'] ?? 1);
    if ($selectedVehicleQty < 1) {
        $selectedVehicleQty = 1;
    }
    $selectedVehicleSelectionJson = old('items.'.$itemId.'.activity_vehicle_selection_json', null);
    if ($selectedVehicleSelectionJson === null) {
        $rawSel = $item['activity_vehicle_selection'] ?? null;
        if (is_string($rawSel)) {
            $selectedVehicleSelectionJson = $rawSel;
        } elseif (is_array($rawSel) && !empty($rawSel)) {
            $selectedVehicleSelectionJson = json_encode($rawSel);
        } elseif ($selectedVehicleId > 0) {
            $selectedVehicleSelectionJson = json_encode([(string) $selectedVehicleId => $selectedVehicleQty]);
        } else {
            $selectedVehicleSelectionJson = '{}';
        }
    }
    $selectedVehicleSelection = json_decode($selectedVehicleSelectionJson, true) ?: [];
    $activityVehicles = $activityVehicles ?? collect();
    $vehicleTypesMap = $vehicleTypesMap ?? [];
@endphp

@if($catalog)
<div class="mt-3 pt-3 border-top cart-activity-picker" id="cart-activity-{{ $itemId }}"
     data-item-id="{{ $itemId }}"
     data-persons="{{ $item['persons'] ?? 1 }}"
     data-adults="{{ $item['adults'] ?? $item['persons'] ?? 1 }}"
     data-children="{{ $item['children'] ?? 0 }}"
     data-infants="{{ $item['infants'] ?? 0 }}"
     data-currency-code="{{ $currencyCode }}"
     data-currency-symbol="{{ $currencySymbol }}"
     data-stored-unit-price="{{ $item['unit_price'] ?? 0 }}"
     data-stored-vehicle-surcharge="{{ $item['vehicle_surcharge'] ?? 0 }}"
     data-stored-subtotal="{{ $item['subtotal'] ?? 0 }}"
     data-stored-total="{{ $item['total_price'] ?? 0 }}"
     data-stored-vehicle-qty="{{ $selectedVehicleQty }}"
     data-stored-vehicle-selection='@json($selectedVehicleSelection)'
     data-stored-tax='@json($item["tax_breakdown"] ?? [])'
     data-package-id="{{ $item['package_id'] ?? '' }}"
     data-booking-type="{{ $item['activity_booking_type'] ?? 'full' }}">

    @if(!$item['offers_both_services'])
        <input type="hidden" name="items[{{ $itemId }}][activity_service_mode]" value="{{ $selectedMode }}">
    @endif

    <h6 class="small fw-bold text-dark mb-3">
        <i class="bi bi-signpost-split me-1 text-primary"></i>Select Route <span class="text-danger">*</span>
    </h6>

    @foreach(['sic' => 'SIC Shared', 'pvt' => 'PVT Private'] as $mode => $modeLabel)
        @php
            $routes = $catalog[$mode] ?? [];
            $panelVisible = $selectedMode === $mode || (!$selectedMode && $mode === 'sic' && empty($catalog['offers_both']));
        @endphp
        @if(count($routes) > 0)
        <div class="cart-activity-routes-panel mb-3" data-mode="{{ $mode }}"
             style="{{ $selectedMode === $mode ? '' : 'display:none' }}">
            @if($item['offers_both_services'])
            <p class="text-muted small mb-2">{{ $modeLabel }} routes</p>
            @endif
            <div class="d-flex flex-column gap-2">
                @foreach($routes as $route)
                <label class="cart-activity-route-option border rounded p-2 mb-0 {{ $selectedMode === $mode && $selectedRouteIndex === $route['index'] ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                    <input type="radio"
                        class="form-check-input cart-activity-route-radio"
                        name="items[{{ $itemId }}][activity_route_index]"
                        value="{{ $route['index'] }}"
                        data-mode="{{ $mode }}"
                        data-base-price="{{ $route['price'] }}"
                        data-price="{{ $route['price'] }}"
                        {{ $selectedMode === $mode && $selectedRouteIndex === $route['index'] ? 'checked' : '' }}
                        {{ $selectedMode === $mode ? 'required' : '' }}>
                    <span class="ms-1 small">
                        <strong>{{ $route['title'] }}</strong>
                        @if($route['path'])
                        <span class="text-muted d-block"><i class="bi bi-geo-alt me-1"></i>{{ $route['path'] }}</span>
                        @endif
                        <span class="text-primary fw-semibold d-block mt-1 cart-activity-route-price-label"
                            data-hk-price="{{ $route['price'] }}"
                            data-hk-currency="{{ $currencyCode }}">
                            {{ $currencySymbol }} {{ number_format($route['price'], 0) }} <span class="text-muted fw-normal">per person</span>
                        </span>
                    </span>
                </label>
                @endforeach
            </div>
        </div>
        @endif
    @endforeach

    @error('items.'.$itemId.'.activity_route_index')
        <div class="invalid-feedback d-block is-invalid">{{ $message }}</div>
    @enderror

    @if($activityVehicles->isNotEmpty())
    <div class="cart-activity-vehicles-wrap mt-3 {{ $selectedMode === 'pvt' ? '' : 'd-none' }}" id="cart-vehicles-wrap-{{ $itemId }}">
        <h6 class="small fw-bold text-dark mb-2">
            <i class="bi bi-car-front-fill me-1 text-primary"></i>Choose Private Vehicles <span class="text-danger">*</span>
        </h6>
        <p class="text-muted small mb-2">Select multiple cars if needed for your group size.</p>
        @error('items.'.$itemId.'.activity_vehicle_id')
            <div class="invalid-feedback d-block is-invalid">{{ $message }}</div>
        @enderror
        <div class="row g-2 cart-activity-vehicle-grid" id="cart-vehicle-grid-{{ $itemId }}">
            @foreach($activityVehicles as $vehicle)
                @php
                    $typeLabel = $vehicleTypesMap[$vehicle->vehicle_type] ?? ucfirst($vehicle->vehicle_type);
                    $actCapacity = $vehicle->effectiveActivityCapacity();
                    $vehicleImg = $vehicle->image;
                    if (empty($vehicleImg)) {
                        $vehicleImg = match ($vehicle->vehicle_type) {
                            'sedan' => \App\Models\Setting::get('transfer_fallback_image_sedan', 'assets/img/transfer/car_gallery_1.png'),
                            'muv' => \App\Models\Setting::get('transfer_fallback_image_muv', 'assets/img/transfer/car_gallery_2.png'),
                            'van' => \App\Models\Setting::get('transfer_fallback_image_van', 'assets/img/transfer/car_gallery_3.png'),
                            default => \App\Models\Setting::get('transfer_fallback_image_default', 'assets/img/transfer/car_gallery_1.png'),
                        };
                    }
                @endphp
                @php
                    $vehicleSelQty = (int) ($selectedVehicleSelection[(string) $vehicle->id] ?? $selectedVehicleSelection[$vehicle->id] ?? 0);
                    $vehicleChecked = $vehicleSelQty > 0;
                @endphp
                <div class="col-md-6 cart-activity-vehicle-col" data-vehicle-id="{{ $vehicle->id }}">
                    <label class="cart-activity-vehicle-option border rounded p-2 mb-0 d-flex gap-2 align-items-start {{ $vehicleChecked ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                        <input type="checkbox"
                            class="form-check-input mt-1 cart-activity-vehicle-checkbox"
                            value="{{ $vehicle->id }}"
                            data-vehicle-name="{{ $vehicle->name }}"
                            data-capacity="{{ $actCapacity }}"
                            data-is-luxury="{{ $vehicle->is_luxury ? '1' : '0' }}"
                            data-base-vehicle-price="0"
                            data-vehicle-price="0"
                            data-vehicle-qty="{{ $vehicleChecked ? $vehicleSelQty : 1 }}"
                            {{ $vehicleChecked ? 'checked' : '' }}>
                        <img src="{{ asset($vehicleImg) }}" alt="{{ $vehicle->name }}" class="rounded flex-shrink-0" width="72" height="48" style="object-fit:cover;">
                        <span class="small flex-grow-1">
                            <strong class="d-block">{{ $typeLabel }} - {{ $vehicle->name }}</strong>
                            <span class="text-muted d-block"><i class="bi bi-people-fill me-1"></i>Up to {{ $actCapacity }} pax</span>
                            <span class="cart-activity-vehicle-cars-needed small fw-semibold text-primary d-none d-block"></span>
                            <span class="text-primary fw-semibold d-block mt-1 cart-activity-vehicle-price hk-price d-none"
                                data-hk-price="0"
                                data-hk-currency="{{ $currencyCode }}"></span>
                        </span>
                    </label>
                </div>
            @endforeach
        </div>
        <div class="cart-activity-fleet-summary mt-2 p-2 border rounded bg-light {{ $selectedMode === 'pvt' ? '' : 'd-none' }}">
            <div class="mb-2">
                <span class="small fw-semibold text-dark d-block">Your fleet</span>
                <span class="js-cart-fleet-summary text-muted small">Select vehicles to seat all guests</span>
            </div>
            <ul class="js-cart-fleet-list list-unstyled small mb-0"></ul>
        </div>
        <p class="text-muted small mb-0 mt-2 cart-activity-no-vehicles d-none">No vehicles available for this route.</p>
        <input type="hidden"
            name="items[{{ $itemId }}][activity_vehicle_id]"
            class="cart-activity-vehicle-id-input"
            value="{{ $selectedVehicleId }}">
        <input type="hidden"
            name="items[{{ $itemId }}][activity_vehicle_qty]"
            class="cart-activity-vehicle-qty-input"
            value="{{ $selectedVehicleQty }}">
        <input type="hidden"
            name="items[{{ $itemId }}][activity_vehicle_selection_json]"
            class="cart-activity-vehicle-selection-input"
            value="{{ $selectedVehicleSelectionJson }}">
    </div>
    @endif

    <div class="cart-activity-spots-wrap mt-3" id="cart-spots-{{ $itemId }}">
        <h6 class="small fw-bold text-dark mb-2">
            <i class="bi bi-pin-map-fill me-1 text-primary"></i>Add-ONS (OPTIONAL)
        </h6>
        <div class="cart-activity-spots-list row g-2" id="cart-spots-list-{{ $itemId }}">
            {{-- populated by JS --}}
        </div>
        <p class="text-muted small mb-0 mt-2 cart-activity-no-spots d-none">No add-on spots for this route.</p>
    </div>

    <input type="hidden" name="items[{{ $itemId }}][activity_spots_json]" id="cart-spots-json-{{ $itemId }}" value="{{ json_encode(array_values($selectedSpots)) }}">

    <div class="small border-top pt-2 mt-3 cart-activity-pricing d-none" id="cart-pricing-{{ $itemId }}" aria-hidden="true">
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Per person:</span>
            <span class="fw-semibold text-dark hk-price cart-activity-unit-price"
                data-hk-price="{{ $item['unit_price'] ?? 0 }}"
                data-hk-currency="{{ $currencyCode }}">{{ $currencySymbol }} {{ number_format($item['unit_price'] ?? 0, 0) }}</span>
        </div>
        @if(($item['persons'] ?? 1) > 1)
        <div class="d-flex justify-content-between mb-1">
            <span class="text-muted">Subtotal ({{ $item['persons'] }} guests):</span>
            <span class="fw-semibold text-dark hk-price cart-activity-subtotal"
                data-hk-price="{{ $item['subtotal'] ?? 0 }}"
                data-hk-currency="{{ $currencyCode }}">{{ $currencySymbol }} {{ number_format($item['subtotal'] ?? 0, 0) }}</span>
        </div>
        @endif
        <div class="d-flex justify-content-between mb-1 cart-activity-vehicle-surcharge-row d-none">
            <span class="text-muted">Vehicle surcharge:</span>
            <span class="fw-semibold text-dark hk-price cart-activity-vehicle-surcharge"
                data-hk-price="0"
                data-hk-currency="{{ $currencyCode }}">{{ $currencySymbol }} 0</span>
        </div>
        <div class="d-flex justify-content-between pt-1 border-top mt-1">
            <span class="fw-bold text-dark">Item total <span class="text-muted fw-normal">(incl. tax)</span>:</span>
            <span class="fw-bold text-primary hk-price cart-activity-item-total"
                data-hk-price="{{ $item['total_price'] ?? 0 }}"
                data-hk-currency="{{ $currencyCode }}">{{ $currencySymbol }} {{ number_format($item['total_price'] ?? 0, 0) }}</span>
        </div>
    </div>
</div>
@endif
