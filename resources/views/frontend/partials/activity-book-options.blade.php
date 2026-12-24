@php
    $sicRoutes = $sicRoutes ?? $package->sicRoutes();
    $pvtRoutes = $pvtRoutes ?? $package->pvtRoutes();
    $sicRouteCount = count($sicRoutes);
    $pvtRouteCount = count($pvtRoutes);
    $showSicPanel = ($offersBoth || $isSic) && ($sicRouteCount > 0 || (!$isPvt && $sicRouteCount === 0));
    $showPvtPanel = ($offersBoth || $isPvt) && $pvtRouteCount > 0;
    $activeMode = $defaultServiceMode;
    $optionImg = $package->featured_image
        ? asset($package->featured_image)
        : asset('assets/img/home1/tour-package-img1.jpg');
@endphp

<div class="car-options-section mb-4">
    @if($sicRouteCount > 0 || ($isSic && !$showPvtPanel))
    <div class="activity-routes-panel" id="sic-routes-panel" data-service-mode="sic" style="{{ $offersBoth && $activeMode !== 'sic' ? 'display:none' : '' }}">
        @if($offersBoth && $sicRouteCount > 0)
        <p class="text-muted small mb-3"><i class="bi bi-people-fill text-primary me-1"></i> SIC shared routes — per-person pricing plus spot add-ons.</p>
        @endif

        @if($sicRouteCount > 0)
            @foreach($sicRoutes as $idx => $route)
                @include('frontend.partials.activity-route-option-card', [
                    'route' => $route,
                    'idx' => $idx,
                    'serviceMode' => 'sic',
                    'routePriceSic' => $package->customerRouteSalePrice($route, 'sic'),
                    'routePricePvt' => $package->customerRouteSalePrice($route, 'pvt'),
                    'showRoutePrice' => false,
                    'isFirst' => $idx === 0,
                    'optionImg' => $optionImg,
                    'package' => $package,
                    'sym' => $sym,
                    'offersBoth' => $offersBoth,
                    'defaultServiceMode' => $defaultServiceMode,
                    'activityVehicles' => $activityVehicles ?? collect(),
                    'vehicleTypesMap' => $vehicleTypesMap ?? [],
                ])
            @endforeach
        @else
            @include('frontend.partials.activity-route-option-card', [
                'route' => ['title' => $package->title, 'from' => '', 'to' => '', 'spots' => []],
                'idx' => 0,
                'serviceMode' => 'sic',
                'routePriceSic' => $package->customerDisplayPrice('sic'),
                'routePricePvt' => $package->customerDisplayPrice('pvt'),
                'showRoutePrice' => false,
                'isFirst' => true,
                'isFallback' => true,
                'optionImg' => $optionImg,
                'package' => $package,
                'sym' => $sym,
                'offersBoth' => $offersBoth,
                'defaultServiceMode' => $defaultServiceMode,
                'activityVehicles' => $activityVehicles ?? collect(),
                'vehicleTypesMap' => $vehicleTypesMap ?? [],
            ])
        @endif
    </div>
    @endif

    @if($pvtRouteCount > 0)
    <div class="activity-routes-panel" id="pvt-routes-panel" data-service-mode="pvt" style="{{ $offersBoth && $activeMode !== 'pvt' ? 'display:none' : '' }}">
        @if($offersBoth)
        <p class="text-muted small mb-3"><i class="bi bi-car-front-fill text-warning me-1"></i> PVT private routes — per-route pricing plus spot add-ons.</p>
        @endif

        @foreach($pvtRoutes as $idx => $route)
            @php
                $routePricePvt = $package->customerRouteSalePrice($route, 'pvt');
            @endphp
            @include('frontend.partials.activity-route-option-card', [
                'route' => $route,
                'idx' => $idx,
                'serviceMode' => 'pvt',
                'routePriceSic' => $package->customerRouteSalePrice($route, 'sic'),
                'routePricePvt' => $routePricePvt,
                'showRoutePrice' => true,
                'isFirst' => $idx === 0,
                'optionImg' => $optionImg,
                'package' => $package,
                'sym' => $sym,
                'offersBoth' => $offersBoth,
                'defaultServiceMode' => $defaultServiceMode,
                'activityVehicles' => $activityVehicles ?? collect(),
                'vehicleTypesMap' => $vehicleTypesMap ?? [],
            ])
        @endforeach
    </div>
    @endif
</div>


@if($package->description || $package->included_services || $package->excluded_services)
<div class="activity-detail-extra mb-4">
    @if($package->description)
    <div class="mb-4">
        <h4 class="font-poppins fw-bold text-dark mb-3">About this activity</h4>
        <div class="text-muted" style="line-height: 1.75;">
            {!! nl2br(e($package->description)) !!}
        </div>
    </div>
    @endif

    @if($package->included_services || $package->excluded_services)
    <div class="row g-3">
        @if($package->included_services)
        <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                <h6 class="text-success fw-bold mb-2"><i class="bi bi-check-circle-fill me-1"></i>Included</h6>
                <ul class="mb-0 ps-3 small text-muted">
                    @foreach((is_array($package->included_services) ? $package->included_services : explode("\n", $package->included_services)) as $item)
                    @if(trim($item))<li>{{ trim($item) }}</li>@endif
                    @endforeach
                </ul>
            </div>
        </div>
        @endif
        @if($package->excluded_services)
        <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100" style="background: #fef2f2; border-color: #fecaca !important;">
                <h6 class="text-danger fw-bold mb-2"><i class="bi bi-x-circle-fill me-1"></i>Excluded</h6>
                <ul class="mb-0 ps-3 small text-muted">
                    @foreach((is_array($package->excluded_services) ? $package->excluded_services : explode("\n", $package->excluded_services)) as $item)
                    @if(trim($item))<li>{{ trim($item) }}</li>@endif
                    @endforeach
                </ul>
            </div>
        </div>
        @endif
    </div>
    @endif
</div>
@endif
