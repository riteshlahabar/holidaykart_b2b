@php
    $colClass = $colClass ?? 'col-lg-4 col-md-6';
    $categoryLabels = [
        'arrival' => 'Airport Arrival',
        'departure' => 'Airport Departure',
        'intercity' => 'Hotel to Hotel',
    ];
    $typeLabel = $categoryLabels[$route->category] ?? 'Transfer';
    $pathLabel = ($route->pickup_label && $route->dropoff_label)
        ? $route->pickup_label . ' → ' . $route->dropoff_label
        : null;
    $lowestPrice = $route->lowestVehiclePrice();
    $lowestDisplay = ($lowestPrice !== null && $lowestPrice > 0)
        ? \App\Support\PriceMarkup::apply($lowestPrice)
        : null;
    $bookUrl = route('transfer.book', ['route' => $route->id]);
@endphp
<div class="{{ $colClass }} wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
    <article class="hk-home-transfer-card">
        <a href="{{ $bookUrl }}" class="hk-home-transfer-card__media">
            <img src="{{ $route->imageUrl() }}" alt="{{ $route->title }}" loading="lazy">
            <span class="hk-home-transfer-card__badge">{{ $typeLabel }}</span>
        </a>
        <div class="hk-home-transfer-card__body">
            <h3 class="hk-home-transfer-card__title">
                <a href="{{ $bookUrl }}">{{ $route->title }}</a>
            </h3>
            @if($pathLabel)
                <p class="hk-home-transfer-card__path"><i class="bi bi-geo-alt"></i> {{ $pathLabel }}</p>
            @endif
            <p class="hk-home-transfer-card__duration"><i class="bi bi-clock"></i> {{ $route->durationLabel() }}</p>
            <div class="hk-home-transfer-card__foot">
                <div class="hk-home-transfer-card__price">
                    <span class="hk-home-transfer-card__price-label">From</span>
                    @if($lowestDisplay)
                        @include('frontend.partials.hk-price', [
                            'amount' => $lowestDisplay,
                            'currencyCode' => $route->currencyCode(),
                            'symbol' => $route->currencySymbol(),
                            'tag' => 'strong',
                        ])
                    @else
                        <strong>—</strong>
                    @endif
                    <span>per vehicle</span>
                </div>
                <a href="{{ $bookUrl }}" class="hk-home-transfer-card__btn">Book Now</a>
            </div>
        </div>
    </article>
</div>
