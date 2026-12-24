@php
    $colClass = $colClass ?? 'col-xl-3 col-lg-3 col-md-6';
    $inSlider = $inSlider ?? false;
    $compact = $compact ?? false;
    $detailsUrl = route('packages.details', $package->slug);
    $bookUrl = $detailsUrl . '#book';

    $durationRaw = trim((string) ($package->duration ?? ''));
    $durationCompact = $durationRaw;
    if (preg_match('/(\d+)\s*D(?:ays?)?/i', $durationRaw, $dMatch)) {
        $days = (int) $dMatch[1];
        $nights = preg_match('/(\d+)\s*N(?:ights?)?/i', $durationRaw, $nMatch)
            ? (int) $nMatch[1]
            : max(0, $days - 1);
        $durationCompact = $days . 'D, ' . $nights . 'N';
    }

    if ($compact) {
        $itinerarySummary = trim((string) ($package->location ?? $package->country ?? ''));
    } else {
        $itinerarySummary = trim((string) ($package->location ?? ''));
        if (is_array($package->itinerary) && count($package->itinerary) > 0) {
            $parts = [];
            foreach ($package->itinerary as $day) {
                $title = trim((string) ($day['title'] ?? ''));
                if ($title !== '') {
                    $parts[] = $title;
                }
            }
            if ($parts) {
                $itinerarySummary = implode(', ', array_slice(array_unique($parts), 0, 4));
            }
        }
    }

    $cardBoxes = $compact ? [] : (method_exists($package, 'cardBoxes') ? $package->cardBoxes() : []);
@endphp
@if(!$inSlider)
<div class="{{ $colClass }} wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
@endif
    <article class="hk-pkg-card{{ $compact ? ' hk-pkg-card--compact' : '' }}">
        <a href="{{ $detailsUrl }}" class="hk-pkg-card__media">
            <img src="{{ asset($package->featured_image ?: 'assets/img/home1/tour-package-img1.jpg') }}" alt="{{ $package->title }}" loading="lazy">
            @if($showHotBadge ?? $package->featured)
                <span class="hk-pkg-card__hot">Hot Sale!</span>
            @endif
        </a>

        <div class="hk-pkg-card__body">
            <div class="hk-pkg-card__head">
                <h3 class="hk-pkg-card__title">
                    <a href="{{ $detailsUrl }}">{{ $package->title }}</a>
                </h3>
            </div>

            <div class="hk-pkg-card__mid">
                <div class="hk-pkg-card__info">
                    @if($durationCompact)
                        <p class="hk-pkg-card__duration">{{ $durationCompact }}</p>
                    @endif
                    @if($itinerarySummary)
                        <p class="hk-pkg-card__itinerary">{{ $itinerarySummary }}</p>
                    @endif
                </div>
                <div class="hk-pkg-card__price">
                    <strong>
                        @if($package->hasActivityRoutes())
                            <small class="hk-pkg-card__from">From </small>
                        @endif
                        @include('frontend.partials.hk-price', [
                            'package' => $package,
                            'amount' => $package->customerDisplayPrice(),
                            'class' => 'd-inline',
                        ])
                    </strong>
                    <span>Per Person</span>
                </div>
            </div>

            <div class="hk-pkg-card__foot{{ $compact ? ' hk-pkg-card__foot--compact' : '' }}">
                @if(count($cardBoxes) > 0)
                    <div class="hk-pkg-card__boxes">
                        @foreach($cardBoxes as $box)
                            <div class="hk-pkg-card__theme">
                                <div class="hk-pkg-card__theme-label">{{ $box['title'] }}</div>
                                <ul class="hk-pkg-card__theme-list">
                                    @foreach($box['items'] as $item)
                                        <li>
                                            <span class="hk-pkg-card__check" aria-hidden="true">
                                                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M1.5 5.2L3.8 7.5L8.5 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </span>
                                            {{ $item }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @elseif(!$compact)
                    <div class="hk-pkg-card__theme hk-pkg-card__theme--empty" aria-hidden="true"></div>
                @endif

                <div class="hk-pkg-card__actions{{ $compact ? ' hk-pkg-card__actions--full' : '' }}">
                    <a href="{{ $detailsUrl }}" class="hk-pkg-card__btn hk-pkg-card__btn--outline">View Details</a>
                    <a href="{{ $bookUrl }}" class="hk-pkg-card__btn hk-pkg-card__btn--solid">Buy Package</a>
                </div>
            </div>
        </div>
    </article>
@if(!$inSlider)
</div>
@endif
