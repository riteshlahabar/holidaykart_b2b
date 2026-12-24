@php
    $routeTitle = $route['title'] ?? ('Route ' . ($idx + 1));
    $routePath = trim(($route['from'] ?? '') . ' → ' . ($route['to'] ?? ''), ' →');
    $spots = $route['spots'] ?? [];
    $routePrice = $showRoutePrice ? $routePricePvt : $routePriceSic;
    $cardSelected = ($isFirst ?? false) && (
        ($serviceMode === 'sic' && (!$offersBoth || ($defaultServiceMode ?? 'sic') === 'sic'))
        || ($serviceMode === 'pvt' && (!$offersBoth || ($defaultServiceMode ?? 'sic') === 'pvt'))
    );
@endphp
@php
    $routeActivityVehicles = $package->routeActivityVehicles($route);
@endphp
<div class="gyg-option-card js-activity-route-card {{ $cardSelected ? 'is-selected' : 'is-collapsed' }}"
     data-route-index="{{ $idx }}"
     data-service-mode="{{ $serviceMode }}"
     data-price-sic="{{ $routePriceSic }}"
     data-price-pvt="{{ $routePricePvt }}"
     data-activity-vehicles='@json($routeActivityVehicles)'
     data-allowed-vehicles='@json(collect($routeActivityVehicles)->pluck('vehicle_id')->all())'>
    <div class="gyg-option-header js-gyg-toggle">
        <h5 class="gyg-option-title">
            @if($offersBoth)
            <span class="badge {{ $serviceMode === 'pvt' ? 'bg-warning text-dark' : 'bg-primary' }} me-1" style="font-size:10px;vertical-align:middle;">{{ strtoupper($serviceMode) }}</span>
            @endif
            {{ $routeTitle }}
        </h5>
        <i class="bi bi-chevron-up gyg-option-arrow"></i>
    </div>
    <div class="gyg-option-body">
        <!-- Step 1: Default Details -->
        <div class="route-step-1">
            <div class="row gyg-option-content-row">
                <div class="col-md-7 gyg-option-content-left">
                    @if(!empty($isFallback) && $package->short_description)
                    <p class="gyg-option-desc">{{ $package->short_description }}</p>
                    @elseif($routePath)
                    <p class="gyg-option-desc"><i class="bi bi-signpost-split me-1 text-primary"></i>{{ $routePath }}</p>
                    @elseif($package->short_description)
                    <p class="gyg-option-desc">{{ $package->short_description }}</p>
                    @endif

                    <div class="gyg-option-specs">
                        @if($package->duration)
                        <div class="gyg-spec-item">
                            <i class="bi bi-clock-fill"></i>
                            <span>{{ $package->duration }}</span>
                        </div>
                        @endif
                        @if($package->location)
                        <div class="gyg-spec-item">
                            <i class="bi bi-geo-alt-fill"></i>
                            <span>{{ $package->location }}</span>
                        </div>
                        @endif
                        @foreach($spots as $spot)
                        <div class="gyg-spec-item">
                            <i class="bi bi-pin-map-fill"></i>
                            <span>{{ $spot['name'] ?? 'Spot' }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-5 gyg-option-content-right">
                    <div class="gyg-option-car-gallery">
                        <a href="{{ $optionImg }}" data-fancybox="activity-route-{{ $serviceMode }}-{{ $idx }}">
                            <img src="{{ $optionImg }}" alt="{{ $routeTitle }}" class="gyg-car-main-img img-fluid rounded-3">
                        </a>
                    </div>
                </div>
            </div>

            <div class="gyg-cancellation-row">
                <div class="gyg-cancel-item">
                    <i class="bi bi-check-lg"></i>
                    <span>{{ \App\Models\Setting::get('transfer_sidebar_cancel_desc', 'Cancel up to 24 hours in advance for a full refund') }}</span>
                </div>
                <div class="gyg-cancel-item">
                    <i class="bi bi-check-lg"></i>
                    <span>{{ \App\Models\Setting::get('transfer_sidebar_reserve_desc', 'Keep your travel plans flexible — book your spot and pay nothing today.') }}</span>
                </div>
            </div>

            <div class="gyg-option-footer d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="gyg-price-wrap">
                    <div class="gyg-price-num-row">
                        @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $routePrice, 'class' => 'gyg-price-active', 'role' => 'route-card-price'])
                    </div>
                    <span class="gyg-price-subtext">
                        per person
                    </span>
                </div>
                <div class="gyg-actions-wrap">
                    <button type="button" class="gyg-btn-continue js-activity-select-route" data-index="{{ $idx }}" data-service-mode="{{ $serviceMode }}">Select and continue</button>
                </div>
            </div>
        </div>

        <!-- Step 2: Choose your vehicle (PVT only) -->
        @if($serviceMode === 'pvt' && !empty($activityVehicles) && $activityVehicles->isNotEmpty())
        <div class="route-step-2 d-none mt-3 pt-3 border-top">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 js-route-back-to-step-1 text-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to details
                </button>
                <span class="small text-muted">Step 2 of {{ count($spots) > 0 ? '3' : '2' }}</span>
            </div>
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-car-front-fill text-primary me-1"></i> Choose your vehicles</h6>
            <p class="small text-muted mb-3">Select multiple cars if needed — e.g. 1 Etios (5 pax) + 1 Honda City (4 pax) for 9 guests.</p>
            <div class="activity-vehicle-grid select-vehicle-grid-inline">
                @foreach($activityVehicles as $vehicle)
                    @php
                        // Filter by allowed vehicles on this route
                        $isAllowed = empty($routeActivityVehicles) || collect($routeActivityVehicles)->contains('vehicle_id', $vehicle->id);
                        if (!$isAllowed) continue;

                        $typeLabel = $vehicleTypesMap[$vehicle->vehicle_type] ?? ucfirst($vehicle->vehicle_type);
                        $actCapacity = $vehicle->effectiveActivityCapacity();
                        $isLuxury = (bool) $vehicle->is_luxury;

                        $vehicleImg = $vehicle->image;
                        if (empty($vehicleImg)) {
                            $vehicleImg = match ($vehicle->vehicle_type) {
                                'sedan' => \App\Models\Setting::get('transfer_fallback_image_sedan', 'assets/img/transfer/car_gallery_1.png'),
                                'muv' => \App\Models\Setting::get('transfer_fallback_image_muv', 'assets/img/transfer/car_gallery_2.png'),
                                'van' => \App\Models\Setting::get('transfer_fallback_image_van', 'assets/img/transfer/car_gallery_3.png'),
                                default => \App\Models\Setting::get('transfer_fallback_image_default', 'assets/img/transfer/car_gallery_1.png'),
                            };
                        }
                        
                        // Retrieve the specific price set for this vehicle in the route meta
                        $matchedVehicleMeta = collect($routeActivityVehicles)->firstWhere('vehicle_id', $vehicle->id);
                        $vPrice = $matchedVehicleMeta ? (float) ($matchedVehicleMeta['price'] ?? 0) : 0.0;
                    @endphp
                    <button type="button"
                            class="activity-vehicle-tile js-activity-vehicle-card-inline"
                            data-vehicle-id="{{ $vehicle->id }}"
                            data-vehicle-name="{{ $vehicle->name }}"
                            data-capacity="{{ $actCapacity }}"
                            data-is-luxury="{{ $isLuxury ? '1' : '0' }}"
                            data-vehicle-price="{{ $vPrice }}"
                            aria-pressed="false">
                        <span class="activity-vehicle-tile__check" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                        <span class="activity-vehicle-tile__img-wrap">
                            <img src="{{ asset($vehicleImg) }}" alt="{{ $vehicle->name }}" class="activity-vehicle-tile__img" loading="lazy">
                        </span>
                        <span class="activity-vehicle-tile__body text-start">
                            <span class="activity-vehicle-tile__title d-block">
                                <span class="activity-vehicle-tile__type">{{ $typeLabel }}</span>
                                <span class="activity-vehicle-tile__name fw-bold">{{ $vehicle->name }}</span>
                            </span>
                            <span class="activity-vehicle-tile__meta d-block">
                                <i class="bi bi-people-fill"></i> Up to {{ $actCapacity }} pax
                            </span>
                            <span class="activity-vehicle-tile__cars-needed small fw-semibold text-primary d-none" data-role="vehicle-cars-needed"></span>
                            <span class="activity-vehicle-tile__price hk-price small fw-semibold text-primary" data-role="vehicle-tile-price-inline"></span>
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Fleet summary -->
            <div class="mt-4 p-3 border rounded bg-light">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Your fleet</h6>
                        <p class="js-activity-fleet-summary small text-muted mb-0">Select one or more vehicles to seat all guests</p>
                    </div>
                    <ul class="js-activity-fleet-list list-unstyled small mb-0 text-end"></ul>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-primary btn-sm px-4 py-2 fw-bold js-activity-vehicle-continue">Continue</button>
            </div>
        </div>
        @endif

        <!-- Step 3: Add-on Spots -->
        @if(count($spots) > 0)
        <div class="route-step-3 d-none mt-3 pt-3 border-top">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 js-route-back-to-prev-step text-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </button>
                <span class="small text-muted">Add-ONS (OPTIONAL)</span>
            </div>
            <h6 class="fw-bold text-dark mb-3"><i class="bi bi-geo-alt-fill text-primary me-1"></i> Add-ONS (OPTIONAL)</h6>
            
            <div class="activity-spot-grid">
                @foreach($spots as $spot)
                    @php
                        $name = $spot['name'] ?? 'Spot';
                        $price = floatval($spot['price'] ?? 0);
                        $childPrice = array_key_exists('child_price', $spot) && $spot['child_price'] !== null && $spot['child_price'] !== ''
                            ? floatval($spot['child_price'])
                            : $price;
                        $img = $spot['image'] ?? null;
                        if ($img && !str_starts_with($img, 'http://') && !str_starts_with($img, 'https://')) {
                            $img = asset($img);
                        } else {
                            $img = $img ?: asset('assets/img/home1/tour-package-img1.jpg');
                        }
                    @endphp
                    <label class="activity-spot-tile js-activity-spot-tile-inline" role="button" tabindex="0">
                        <input type="checkbox" class="spot-addon-cb-inline d-none" value="{{ $name }}" data-price="{{ $price }}" data-child-price="{{ $childPrice }}">
                        <div class="activity-spot-tile__check"><i class="bi bi-check-lg"></i></div>
                        <div class="activity-spot-tile__img-wrap">
                            <img src="{{ $img }}" alt="{{ $name }}" class="activity-spot-tile__img" loading="lazy">
                        </div>
                        <div class="activity-spot-tile__body text-start">
                            <strong class="activity-spot-tile__name d-block">{{ $name }}</strong>
                            @if($price > 0 || $childPrice > 0)
                                <div class="activity-spot-tile__price small fw-semibold text-primary">
                                    <span class="d-block">
                                        Adult
                                        @include('frontend.partials.hk-price', [
                                            'package' => $package,
                                            'amount' => $price,
                                            'class' => 'd-inline',
                                            'prefix' => '+',
                                        ])
                                    </span>
                                    <span class="d-block text-muted fw-normal" style="font-size:0.85em;">
                                        Child
                                        @include('frontend.partials.hk-price', [
                                            'package' => $package,
                                            'amount' => $childPrice,
                                            'class' => 'd-inline',
                                            'prefix' => '+',
                                        ])
                                    </span>
                                </div>
                            @else
                                <span class="activity-spot-tile__price small fw-semibold text-primary">Free</span>
                            @endif
                        </div>
                    </label>
                @endforeach
            </div>
                            
            <div class="d-flex justify-content-end mt-3">
                <button type="button" class="btn btn-primary btn-sm px-4 py-2 fw-bold js-activity-spots-continue">Continue</button>
            </div>
        </div>
        @endif

        <input type="radio" name="activity_route_radio_{{ $serviceMode }}" value="{{ $idx }}" class="d-none activity-route-radio"
            {{ $cardSelected ? 'checked' : '' }}
            data-price="{{ $routePrice }}"
            data-price-sic="{{ $routePriceSic }}"
            data-price-pvt="{{ $routePricePvt }}"
            data-service-mode="{{ $serviceMode }}"
            data-spots='@json($spots)'
            data-activity-vehicles='@json($routeActivityVehicles)'
            data-allowed-vehicles='@json(collect($routeActivityVehicles)->pluck('vehicle_id')->all())'>
    </div>
</div>
