@php
    $sym = $package->currencySymbol();
    $isActivity = ($package->type ?? '') === 'activity';
    $colClass = $colClass ?? 'col-lg-4 col-md-6';
    $sicRouteCount = $isActivity ? count($package->sicRoutes()) : 0;
    $sicPrice = $isActivity ? $package->customerDisplayPrice('sic') : $package->customerDisplayPrice();
    $pvtPrice = $isActivity && $package->offersPvt() ? $package->customerDisplayPrice('pvt') : null;
@endphp
<div class="{{ $colClass }} wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
    <article class="hk-activity-card hk-activity-card--v4">
        <a href="{{ route('packages.details', $package->slug) }}" class="hk-activity-card__img d-block text-decoration-none">
            <img src="{{ asset($package->featured_image ?: 'assets/img/home1/tour-package-img1.jpg') }}" alt="{{ $package->title }}" loading="lazy">
            <div class="hk-activity-card__badges">
                <div class="d-flex gap-1 flex-wrap">
                    @if($isActivity && $package->activity_mode)
                        @if($package->offersBothServices())
                            <span class="hk-badge hk-badge--sic">SIC</span>
                            <span class="hk-badge hk-badge--pvt">PVT</span>
                        @else
                            <span class="hk-badge hk-badge--{{ $package->activity_mode }}">{{ strtoupper($package->activity_mode) }}</span>
                        @endif
                    @endif
                    @if($package->featured)
                        <span class="hk-badge hk-badge--featured">Featured</span>
                    @endif
                </div>
            </div>
            @if($isActivity && !$package->offersBothServices())
            <div class="hk-activity-card__overlay-price">
                <small>From per person</small>
                @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'tag' => 'strong'])
            </div>
            @endif
        </a>
        <div class="hk-activity-card__body">
            <h3 class="hk-activity-card__title">
                <a href="{{ route('packages.details', $package->slug) }}">{{ $package->title }}</a>
            </h3>
            <div class="hk-activity-card__meta">
                <span><i class="bi bi-geo-alt"></i> {{ $package->location }}@if($package->country && $package->location !== $package->country), {{ $package->country }}@endif</span>
                @if($package->duration)
                    <span><i class="bi bi-clock"></i> {{ $package->duration }}</span>
                @endif
                @if($isActivity && $package->hasActivityRoutes())
                    <span><i class="bi bi-signpost-split"></i> {{ $package->routeCountLabel() }}</span>
                @endif
            </div>
            <div class="hk-activity-card__footer">
                @if($isActivity && $package->offersBothServices())
                <div class="hk-activity-card__price hk-activity-card__price-dual">
                    <span class="sic">SIC @if($sicRouteCount > 1)from @endif
                    @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $sicPrice, 'class' => 'd-inline'])</span>
                    <span class="pvt">PVT from @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $pvtPrice, 'class' => 'd-inline'])</span>
                </div>
                @else
                <div class="hk-activity-card__price">
                    <label>Per person</label>
                    <strong>
                        @if($isActivity && $package->isSicActivity() && $sicRouteCount > 1)
                            <span class="from">from </span>
                        @elseif($isActivity && $package->isPvtActivity() && $package->hasPvtRoutes())
                            <span class="from">from </span>
                        @elseif(!$isActivity && $package->hasActivityRoutes())
                            <span class="from">from </span>
                        @endif
                        @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'class' => 'd-inline'])
                    </strong>
                </div>
                @endif
                <a href="{{ route('packages.details', $package->slug) }}" class="hk-btn-book">
                    View <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </article>
</div>
