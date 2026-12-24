@extends('layouts.frontend')

@section('title', ($package->seo_title ?? $package->title . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart')))
@section('meta_description', $package->seo_description ?? Str::limit(strip_tags($package->description), 160))

@php
    $sym = $package->currencySymbol();
    $isActivity = $package->type === 'activity';
    $isPvt = $package->isPvtActivity();
    $isSic = $package->isSicActivity();
    $offersBoth = $package->offersBothServices();
    $defaultServiceMode = old('activity_service_mode', $offersBoth ? 'sic' : ($isPvt && !$isSic ? 'pvt' : 'sic'));
    $sicRoutes = $package->sicRoutes();
    $pvtRoutes = $package->pvtRoutes();
    $hasSicRoutes = $package->hasSicRoutes();
    $hasPvtRoutes = $package->hasPvtRoutes();
    $packageTaxes = $package->taxes->where('is_active', true)->map(fn ($t) => [
        'id' => $t->id,
        'name' => $t->name,
        'percentage' => (float) $t->percentage,
    ])->values();
    $activityVehicles = ($isActivity && ($isPvt || $offersBoth))
        ? \App\Models\TransferVehicle::forActivityBooking()
        : collect();
    $vehicleTypesMap = \App\Models\TransferVehicle::types();
    $activityVehiclesForJs = $activityVehicles->map(function ($v) use ($vehicleTypesMap) {
        return [
            'id' => $v->id,
            'name' => $v->name,
            'type' => $v->vehicle_type,
            'typeLabel' => $vehicleTypesMap[$v->vehicle_type] ?? ucfirst($v->vehicle_type),
            'capacity' => $v->effectiveActivityCapacity(),
            'luggage' => $v->luggage_capacity,
            'isLuxury' => (bool) $v->is_luxury,
            'image' => $v->image ? asset($v->image) : null,
        ];
    })->values();
    $heroImg = $package->featured_image
        ? asset($package->featured_image)
        : asset('assets/img/home1/tour-package-img1.jpg');
@endphp

@if($isActivity)
@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.5">
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=24">
@endsection

@section('body_class')
transfer-page activity-booking-page
@endsection

@section('content')
<div class="transfer-booking-page">
    <div class="breadcrumb-section four">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('packages') }}?tab=activities">Activities</a></li>
                    <li>Book</li>
                </ul>
                <h1>{{ \App\Models\Setting::get('activity_page_title', 'Book Your Activity') }}</h1>
                <p class="banner-subtitle">
                    Complete your booking for <span class="booking-name-highlight">{{ $package->title }}</span>
                    @if($package->location)
                    · {{ $package->location }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="transfer-booking-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    @if(session('success'))
                    <div class="alert alert-success mb-4">{{ session('success') }}</div>
                    @endif
                    @if($errors->any())
                    <div class="alert alert-danger mb-4">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                    @endif

                    <form action="{{ route('book.submit') }}" method="POST" class="package-book-form"
                          data-logged-in="1"
                          data-cart-url="{{ route('cart.add') }}">
                        @csrf
                        <input type="hidden" name="package_id" value="{{ $package->id }}">
                        <input type="hidden" name="display_currency_code" value="{{ $package->currencyCode() }}">
                        <input type="hidden" name="activity_route_index" id="activity_route_index" value="0">
                        <input type="hidden" name="activity_spots" id="activity_spots_json" value="[]">
                        <input type="hidden" name="activity_vehicle_id" id="activity_vehicle_id" value="">
                        <input type="hidden" name="activity_vehicle_qty" id="activity_vehicle_qty" value="1">
                        <input type="hidden" name="activity_vehicle_selection" id="activity_vehicle_selection" value="{}">
                        @if($offersBoth)
                        <input type="hidden" name="activity_service_mode" id="activity_service_mode" value="{{ $defaultServiceMode }}">
                        @endif

                        <div class="row g-4">
                            <div class="col-lg-8">
                                @php
                                    $gallery = [];
                                    if ($package->featured_image) {
                                        $gallery[] = $package->featured_image;
                                    }
                                    if (is_array($package->gallery_images)) {
                                        foreach ($package->gallery_images as $img) {
                                            if ($img && !in_array($img, $gallery, true)) {
                                                $gallery[] = $img;
                                            }
                                        }
                                    }
                                    if (empty($gallery)) {
                                        $gallery = ['assets/img/home1/tour-package-img1.jpg'];
                                    }
                                    $baseGalleryCount = count($gallery);
                                    while (count($gallery) < 5) {
                                        $gallery[] = $gallery[count($gallery) % $baseGalleryCount];
                                    }
                                @endphp

                                <div class="gyg-image-grid-wrap mb-4">
                                    <div class="gyg-image-grid">
                                        <a href="{{ asset($gallery[0]) }}" class="gyg-grid-main" data-fancybox="activity-gallery">
                                            <img src="{{ asset($gallery[0]) }}" alt="{{ $package->title }}" style="border-radius: 12px 0 0 12px; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[1]) }}" class="gyg-grid-sub" data-fancybox="activity-gallery">
                                            <img src="{{ asset($gallery[1]) }}" alt="{{ $package->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[2]) }}" class="gyg-grid-sub" data-fancybox="activity-gallery">
                                            <img src="{{ asset($gallery[2]) }}" alt="{{ $package->title }}" style="border-radius: 0 12px 0 0; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[3]) }}" class="gyg-grid-sub" data-fancybox="activity-gallery">
                                            <img src="{{ asset($gallery[3]) }}" alt="{{ $package->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        <a href="{{ asset($gallery[4]) }}" class="gyg-grid-sub" data-fancybox="activity-gallery">
                                            <img src="{{ asset($gallery[4]) }}" alt="{{ $package->title }}" style="border-radius: 0 0 12px 0; width: 100%; height: 100%; object-fit: cover;">
                                        </a>
                                        @for($i = 5; $i < count($gallery); $i++)
                                        <a href="{{ asset($gallery[$i]) }}" data-fancybox="activity-gallery" class="d-none"></a>
                                        @endfor
                                        <button type="button" class="gyg-view-all-btn" onclick="triggerGygGallery(event)">
                                            <i class="bi bi-grid-3x3-gap-fill"></i> View all photos
                                        </button>
                                    </div>
                                </div>

                                <div class="car-options-section-head mb-3">
                                    <h4 class="mb-3 font-poppins fw-bold text-dark">{{ \App\Models\Setting::get('activity_options_title', 'Choose from available options') }}</h4>
                                    @include('frontend.partials.activity-book-type-row')
                                </div>

                                <div id="activity-full-options-panel">
                                @include('frontend.partials.activity-book-options', [
                                    'activityVehicles' => $activityVehicles,
                                    'vehicleTypesMap' => $vehicleTypesMap,
                                ])
                                </div>
                            </div>

                            <div class="col-lg-4">
                                @include('frontend.partials.activity-book-sidebar')
                            </div>
                        </div>
                    </form>

                    @if($package->hasPackageInfoSections())
                    <div class="mt-4 pt-2">
                        @include('frontend.partials.package-info-accordion', ['package' => $package])
                    </div>
                    @endif

                    @if($relatedPackages->count() > 0)
                    <div class="mt-5 pt-4 border-top">
                        <h4 class="font-poppins fw-bold text-dark mb-4">You may also like</h4>
                        <div class="row gy-4">
                            @foreach($relatedPackages as $rp)
                                @include('frontend.partials.activity-card', ['package' => $rp, 'colClass' => 'col-lg-4 col-md-6'])
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
window.PACKAGE_BOOKING = {
    currency: @json($sym),
    currencyCode: @json($package->currencyCode()),
    basePrice: {{ $package->customerDisplayPrice($defaultServiceMode) }},
    basePriceSic: {{ $package->customerDisplayPrice('sic') }},
    basePricePvt: {{ $package->customerDisplayPrice('pvt') }},
    offersBoth: {{ $offersBoth ? 'true' : 'false' }},
    serviceMode: @json($defaultServiceMode),
    hasSicRoutes: {{ $hasSicRoutes ? 'true' : 'false' }},
    hasPvtRoutes: {{ $hasPvtRoutes ? 'true' : 'false' }},
    sicRouteCount: {{ count($sicRoutes) }},
    pvtRouteCount: {{ count($pvtRoutes) }},
    activityTitle: @json($package->title),
    fallbackSpotImage: @json($heroImg),
    assetBase: @json(asset('')),
    taxes: @json($packageTaxes),
    offersTicketOnly: {{ $package->offersTicketOnlyBooking() ? 'true' : 'false' }},
    ticketPrice: {{ $package->ticketDisplayPrice() }},
    ticketApplyTax: {{ ($package->ticket_apply_tax ?? true) ? 'true' : 'false' }},
    hasActivityVehicles: {{ $activityVehicles->isNotEmpty() ? 'true' : 'false' }},
    activityVehicles: @json($activityVehiclesForJs),
    packageId: {{ (int) $package->id }},
    quoteUrl: @json(route('cart.quote-activity')),
    weekdayOff: @json($package->offDays()),
    sellerState: @json(\App\Support\IndianStates::sellerState()),
};
window.triggerGygGallery = function (e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var firstImg = document.querySelector('.gyg-grid-main');
    if (firstImg) firstImg.click();
};
</script>
<script src="{{ asset('assets/js/gst-tax.js') }}?v=9"></script>
<script src="{{ asset('assets/js/activity-booking.js') }}?v=56"></script>
@endsection

@else
@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.5">
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=25">
@endsection

@section('body_class')
hk-act-page hk-pkg-detail-page
@endsection

@section('content')
@php
    $waPhone = preg_replace('/[^0-9]/', '', \App\Models\Setting::get('contact_phone', '+916289684135'));
    $waText = urlencode('Hi, I want to book "' . $package->title . '" for 10+ persons. Please share a custom quote.');
    $waGroupLink = 'https://wa.me/' . $waPhone . '?text=' . $waText;

    $pkgOptions = $package->packageOptions();
    $pkgRates = $package->packageRates();
    $hasHotels = !empty($pkgOptions['hotels']);
    $hasTransfers = !empty($pkgOptions['transfers']);
    $hasSightseeing = !empty($pkgOptions['sightseeing']);
    $hasMeals = !empty($pkgOptions['meals']);
    $hasAnyOptions = $hasHotels || $hasTransfers || $hasSightseeing || $hasMeals;
    $hasDetailsSection = $package->package_details || $hasAnyOptions || ($package->itinerary && count($package->itinerary) > 0);
    $hasIncExc = $package->included_services || $package->excluded_services;
    $hasPackageInfoSections = $package->hasPackageInfoSections();
    $defaultOptionTab = $hasHotels ? 'hotels' : ($hasTransfers ? 'transfers' : ($hasSightseeing ? 'sightseeing' : 'meals'));
    $inclusionPills = [];
    $incRaw = $package->included_services;
    if (is_array($incRaw)) {
        $inclusionPills = array_values(array_filter(array_map('trim', $incRaw)));
    } elseif (is_string($incRaw) && trim($incRaw) !== '') {
        $inclusionPills = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|,/', $incRaw))));
    }
    $inclusionPills = array_slice($inclusionPills, 0, 8);
    $galleryImages = is_array($package->gallery_images) ? array_values(array_filter($package->gallery_images)) : [];
    if ($package->featured_image && !in_array($package->featured_image, $galleryImages, true)) {
        array_unshift($galleryImages, $package->featured_image);
    }
    if (empty($galleryImages)) {
        $galleryImages = ['assets/img/home1/tour-package-img1.jpg'];
    }
    $baseGalleryCount = count($galleryImages);
    while (count($galleryImages) < 5) {
        $galleryImages[] = $galleryImages[count($galleryImages) % $baseGalleryCount];
    }
@endphp
    <section class="hk-detail-hero hk-pkg-hero">
        <div class="hk-detail-hero__bg" style="background-image: url('{{ $heroImg }}');"></div>
        <div class="hk-detail-hero__overlay"></div>
        <div class="container hk-detail-hero__content">
            <ul class="hk-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('packages') }}">Packages</a></li>
                <li>{{ Str::limit($package->title, 36) }}</li>
            </ul>
            <h1>{{ $package->title }}</h1>
            <div class="hk-detail-chips">
                <span class="hk-detail-chip"><i class="bi bi-clock"></i> {{ $package->duration }}</span>
                <span class="hk-detail-chip"><i class="bi bi-geo-alt"></i> {{ $package->location }}</span>
                <span class="hk-detail-chip"><i class="bi bi-flag"></i> {{ $package->country }}</span>
                <span class="hk-detail-chip hk-detail-chip--price">
                    <i class="bi bi-tag"></i>
                    @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'class' => 'hk-pkg-hero-price', 'suffix' => ' / person'])
                </span>
            </div>
        </div>
    </section>

    <div class="hk-detail-body hk-detail-layout hk-pkg-layout">
        <div class="container">
            <div class="row g-4 g-xl-5">
                <div class="col-lg-8">
                    <div class="gyg-image-grid-wrap mb-4">
                        <div class="gyg-image-grid">
                            <a href="{{ asset($galleryImages[0]) }}" class="gyg-grid-main" data-fancybox="package-gallery">
                                <img src="{{ asset($galleryImages[0]) }}" alt="{{ $package->title }}" style="border-radius: 12px 0 0 12px; width: 100%; height: 100%; object-fit: cover;">
                            </a>
                            <a href="{{ asset($galleryImages[1]) }}" class="gyg-grid-sub" data-fancybox="package-gallery">
                                <img src="{{ asset($galleryImages[1]) }}" alt="{{ $package->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </a>
                            <a href="{{ asset($galleryImages[2]) }}" class="gyg-grid-sub" data-fancybox="package-gallery">
                                <img src="{{ asset($galleryImages[2]) }}" alt="{{ $package->title }}" style="border-radius: 0 12px 0 0; width: 100%; height: 100%; object-fit: cover;">
                            </a>
                            <a href="{{ asset($galleryImages[3]) }}" class="gyg-grid-sub" data-fancybox="package-gallery">
                                <img src="{{ asset($galleryImages[3]) }}" alt="{{ $package->title }}" style="width: 100%; height: 100%; object-fit: cover;">
                            </a>
                            <a href="{{ asset($galleryImages[4]) }}" class="gyg-grid-sub" data-fancybox="package-gallery">
                                <img src="{{ asset($galleryImages[4]) }}" alt="{{ $package->title }}" style="border-radius: 0 0 12px 0; width: 100%; height: 100%; object-fit: cover;">
                            </a>
                            @for($i = 5; $i < count($galleryImages); $i++)
                            <a href="{{ asset($galleryImages[$i]) }}" data-fancybox="package-gallery" class="d-none"></a>
                            @endfor
                            <button type="button" class="gyg-view-all-btn" onclick="triggerPkgGallery(event)">
                                <i class="bi bi-grid-3x3-gap-fill"></i> View all photos
                            </button>
                        </div>
                    </div>

                    <nav class="hk-pkg-jump" id="hk-pkg-jump" aria-label="Package sections">
                        <a href="#pkg-overview" class="hk-pkg-jump__link is-active">Overview</a>
                        @if($hasDetailsSection)
                        <a href="#pkg-details" class="hk-pkg-jump__link">Package Details</a>
                        @endif
                        @if($hasIncExc)
                        <a href="#pkg-inclusions" class="hk-pkg-jump__link">Inclusions/Exclusions</a>
                        @endif
                        @if($hasPackageInfoSections)
                        <a href="#pkg-info-sections" class="hk-pkg-jump__link">Information</a>
                        @endif
                        @if($package->policies)
                        <a href="#pkg-policies" class="hk-pkg-jump__link">Policies</a>
                        @endif
                    </nav>

                    <section class="hk-pkg-section" id="pkg-overview">
                        <div class="hk-pkg-card">
                            <h2 class="hk-pkg-card__title">Overview</h2>
                            <div class="hk-pkg-prose">
                                @if($package->description)
                                    {!! nl2br(e($package->description)) !!}
                                @else
                                    <p class="mb-0 text-muted">Contact us for full details about this experience.</p>
                                @endif
                            </div>

                            @if(!empty($pkgRates))
                            <div class="hk-pkg-rates mt-4 pt-4 border-top">
                                <h3 class="hk-pkg-card__subtitle mb-3">Rates</h3>
                                <div class="table-responsive">
                                    <table class="hk-pkg-table hk-pkg-table--rates">
                                        <thead>
                                            <tr>
                                                <th>Pax Type / Room Sharing</th>
                                                <th>Rate / Person</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($pkgRates as $rate)
                                            <tr>
                                                <td class="fw-medium">{{ $rate['pax_type'] }}</td>
                                                <td class="fw-bold text-dark">{{ $package->rateWithPriceChange((string) ($rate['rate'] ?? '')) }}</td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @endif
                        </div>
                    </section>

                    @if($hasDetailsSection)
                    <section class="hk-pkg-section" id="pkg-details">
                        <div class="hk-pkg-card">
                            <h2 class="hk-pkg-card__title">Package Details</h2>

                            <div class="hk-prebuild-cats" aria-label="Package includes">
                                <div class="hk-prebuild-cat {{ $hasHotels ? '' : 'is-muted' }}">
                                    <span class="hk-prebuild-cat__icon"><i class="bi bi-building"></i></span>
                                    <span>Hotels</span>
                                </div>
                                <div class="hk-prebuild-cat {{ $hasTransfers ? '' : 'is-muted' }}">
                                    <span class="hk-prebuild-cat__icon"><i class="bi bi-bus-front"></i></span>
                                    <span>Transfer</span>
                                </div>
                                <div class="hk-prebuild-cat {{ $hasSightseeing ? '' : 'is-muted' }}">
                                    <span class="hk-prebuild-cat__icon"><i class="bi bi-image"></i></span>
                                    <span>Sightseeing</span>
                                </div>
                                <div class="hk-prebuild-cat {{ $hasMeals ? '' : 'is-muted' }}">
                                    <span class="hk-prebuild-cat__icon"><i class="bi bi-cup-hot"></i></span>
                                    <span>Meals</span>
                                </div>
                            </div>

                            @if($inclusionPills)
                            <div class="hk-prebuild-pills" aria-label="Package highlights">
                                @foreach($inclusionPills as $pill)
                                <span class="hk-prebuild-pill">{{ $pill }}</span>
                                @endforeach
                            </div>
                            @endif

                            @if($package->package_details)
                            <div class="hk-pkg-prose mb-4">
                                {!! nl2br(e($package->package_details)) !!}
                            </div>
                            @endif

                            @if($hasAnyOptions)
                            <div class="hk-pkg-options" id="hk-pkg-options">
                                <div class="hk-pkg-options__nav" role="tablist">
                                    @if($hasHotels)
                                    <button type="button" class="hk-pkg-options__btn {{ $defaultOptionTab === 'hotels' ? 'is-active' : '' }}" data-pkg-option="hotels">
                                        <span class="hk-pkg-options__icon"><i class="bi bi-building"></i></span>
                                        <span>Hotels</span>
                                    </button>
                                    @endif
                                    @if($hasTransfers)
                                    <button type="button" class="hk-pkg-options__btn {{ $defaultOptionTab === 'transfers' ? 'is-active' : '' }}" data-pkg-option="transfers">
                                        <span class="hk-pkg-options__icon"><i class="bi bi-bus-front"></i></span>
                                        <span>Transfer</span>
                                    </button>
                                    @endif
                                    @if($hasSightseeing)
                                    <button type="button" class="hk-pkg-options__btn {{ $defaultOptionTab === 'sightseeing' ? 'is-active' : '' }}" data-pkg-option="sightseeing">
                                        <span class="hk-pkg-options__icon"><i class="bi bi-image"></i></span>
                                        <span>Sightseeing</span>
                                    </button>
                                    @endif
                                    @if($hasMeals)
                                    <button type="button" class="hk-pkg-options__btn {{ $defaultOptionTab === 'meals' ? 'is-active' : '' }}" data-pkg-option="meals">
                                        <span class="hk-pkg-options__icon"><i class="bi bi-cup-hot"></i></span>
                                        <span>Meals</span>
                                    </button>
                                    @endif
                                </div>

                                @if($hasHotels)
                                <div class="hk-pkg-options__panel {{ $defaultOptionTab === 'hotels' ? 'is-active' : '' }}" data-pkg-option-panel="hotels">
                                    <div class="table-responsive">
                                        <table class="hk-pkg-table">
                                            <thead>
                                                <tr>
                                                    <th>Location</th>
                                                    <th>Hotel Name</th>
                                                    <th>Room Category</th>
                                                    <th>Meal Plan</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($pkgOptions['hotels'] as $hotel)
                                                <tr>
                                                    <td>{{ $hotel['location'] ?: '—' }}</td>
                                                    <td class="fw-semibold">{{ $hotel['hotel_name'] ?: '—' }}</td>
                                                    <td>{{ $hotel['room_category'] ?: '—' }}</td>
                                                    <td>{{ $hotel['meal_plan'] ?: '—' }}</td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endif

                                @if($hasTransfers)
                                <div class="hk-pkg-options__panel {{ $defaultOptionTab === 'transfers' ? 'is-active' : '' }}" data-pkg-option-panel="transfers">
                                    <ul class="hk-pkg-option-list">
                                        @foreach($pkgOptions['transfers'] as $item)
                                        <li>
                                            <strong>{{ $item['title'] }}</strong>
                                            @if(!empty($item['description']))
                                            <span>{{ $item['description'] }}</span>
                                            @endif
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif

                                @if($hasSightseeing)
                                <div class="hk-pkg-options__panel {{ $defaultOptionTab === 'sightseeing' ? 'is-active' : '' }}" data-pkg-option-panel="sightseeing">
                                    <ul class="hk-pkg-option-list">
                                        @foreach($pkgOptions['sightseeing'] as $item)
                                        <li>
                                            <strong>{{ $item['title'] }}</strong>
                                            @if(!empty($item['description']))
                                            <span>{{ $item['description'] }}</span>
                                            @endif
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif

                                @if($hasMeals)
                                <div class="hk-pkg-options__panel {{ $defaultOptionTab === 'meals' ? 'is-active' : '' }}" data-pkg-option-panel="meals">
                                    <ul class="hk-pkg-option-list">
                                        @foreach($pkgOptions['meals'] as $item)
                                        <li>
                                            <strong>{{ $item['title'] }}</strong>
                                            @if(!empty($item['description']))
                                            <span>{{ $item['description'] }}</span>
                                            @endif
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                            </div>
                            @endif

                            @if($package->itinerary && count($package->itinerary) > 0)
                            <div class="hk-pkg-itinerary {{ $hasAnyOptions || $package->package_details ? 'mt-4 pt-4 border-top' : '' }}" id="pkg-itinerary">
                                <h3 class="hk-pkg-card__subtitle">Day-wise itinerary</h3>
                                <div class="accordion hk-pkg-accordion" id="itineraryAccordion">
                                    @foreach($package->itinerary as $index => $day)
                                    @php $dayNo = $day['day_no'] ?? ($index + 1); @endphp
                                    <div class="accordion-item">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button {{ $index > 0 ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#dayCollapse{{ $index }}">
                                                Day {{ $dayNo }}{{ !empty($day['title']) ? ' - ' . $day['title'] : '' }}
                                            </button>
                                        </h2>
                                        <div id="dayCollapse{{ $index }}" class="accordion-collapse collapse {{ $index === 0 ? 'show' : '' }}" data-bs-parent="#itineraryAccordion">
                                            <div class="accordion-body">{!! nl2br(e($day['description'] ?? '')) !!}</div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>
                    </section>
                    @endif

                    @if($hasIncExc)
                    <section class="hk-pkg-section" id="pkg-inclusions">
                        <div class="hk-pkg-card">
                            <h2 class="hk-pkg-card__title">Inclusions / Exclusions</h2>
                            <div class="hk-inc-exc">
                                @if($package->included_services)
                                <div class="hk-inc-exc__box hk-inc-exc__box--in">
                                    <h5><i class="bi bi-check-circle-fill me-2"></i>Included</h5>
                                    <ul>
                                        @foreach((is_array($package->included_services) ? $package->included_services : explode("\n", $package->included_services)) as $item)
                                        @if(trim($item))
                                        <li><i class="bi bi-check2"></i> {{ trim($item) }}</li>
                                        @endif
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                                @if($package->excluded_services)
                                <div class="hk-inc-exc__box hk-inc-exc__box--ex">
                                    <h5><i class="bi bi-x-circle-fill me-2"></i>Excluded</h5>
                                    <ul>
                                        @foreach((is_array($package->excluded_services) ? $package->excluded_services : explode("\n", $package->excluded_services)) as $item)
                                        @if(trim($item))
                                        <li><i class="bi bi-x"></i> {{ trim($item) }}</li>
                                        @endif
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                            </div>
                        </div>
                    </section>
                    @endif

                    @include('frontend.partials.package-info-accordion', ['package' => $package])

                    @if($package->policies)
                    <section class="hk-pkg-section" id="pkg-policies">
                        <div class="hk-pkg-card">
                            <h2 class="hk-pkg-card__title">Policies</h2>
                            <div class="hk-pkg-prose hk-pkg-prose--policies">
                                {!! nl2br(e($package->policies)) !!}
                            </div>
                        </div>
                    </section>
                    @endif

                    @include('frontend.partials.package-transfer-search')
                </div>

                <div class="col-lg-4">
                    @php
                        $initAdults = (int) old('adults', 1);
                        $initChildren = (int) old('children', 0);
                        $initInfants = (int) old('infants', 0);
                    @endphp
                    <div class="gyg-sidebar-card package-book-form-wrap hk-prebuild-buy" style="position: sticky; top: 100px;" id="book">
                        <form action="{{ route('book.submit') }}" method="POST" class="package-book-form" data-logged-in="1" data-cart-url="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="package_id" value="{{ $package->id }}">
                            <input type="hidden" name="display_currency_code" value="{{ $package->currencyCode() }}">

                            @error('package_id')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
                            <div class="hk-prebuild-buy__price">
                                <div class="gyg-sidebar-from-price">Starting from</div>
                                <div class="gyg-sidebar-price-row package-online-booking-ui">
                                    @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'class' => 'gyg-sidebar-price hk-prebuild-buy__amount', 'id' => 'package-unit-price'])
                                </div>
                                <span class="gyg-sidebar-price-label">per person</span>
                            </div>

                            {{-- Contact fields --}}
                            <div class="package-contact-fields mb-3">
                                <div class="mb-3">
                                    <label class="search-field-title fw-bold text-dark mb-1" for="pkg-customer-name">Name <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" id="pkg-customer-name" class="form-control rounded-3 package-contact-input @error('customer_name') is-invalid @enderror" style="height:45px;" required maxlength="255" value="{{ old('customer_name') }}">
                                    @error('customer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="search-field-title fw-bold text-dark mb-1" for="pkg-email">Email <span class="text-danger">*</span></label>
                                        <input type="email" name="email" id="pkg-email" class="form-control rounded-3 package-contact-input @error('email') is-invalid @enderror" style="height:45px;" required maxlength="255" value="{{ old('email') }}">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-6">
                                        <label class="search-field-title fw-bold text-dark mb-1" for="pkg-phone">Phone <span class="text-danger">*</span></label>
                                        <input type="tel" name="phone" id="pkg-phone" class="form-control rounded-3 package-contact-input @error('phone') is-invalid @enderror" style="height:45px;" required maxlength="255" value="{{ old('phone') }}" placeholder="+91 98765 43210">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            {{-- Travel date --}}
                            <div class="form-inner mb-3">
                                <label class="search-field-title fw-bold text-dark mb-1"><i class="bi bi-calendar3 me-2 text-primary"></i>Travel Date <span class="text-danger">*</span></label>
                                <input type="date" name="travel_date" class="form-control rounded-3 @error('travel_date') is-invalid @enderror" required min="{{ \Modules\Shared\Support\IndianDate::today()->toDateString() }}" value="{{ old('travel_date') }}" style="height: 45px;">
                                @error('travel_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            {{-- Passenger picker --}}
                            <div class="mb-3 position-relative">
                                <label class="search-field-title fw-bold text-dark"><i class="bi bi-people me-2 text-primary"></i>Travelers <span class="text-danger">*</span></label>
                                <button type="button" class="form-control rounded-3 text-start bg-white d-flex align-items-center justify-content-between @error('persons') is-invalid @enderror" id="pkg-passenger-trigger" style="height:48px; cursor:pointer; border:1px solid #cbd5e1; padding: 0 1rem;">
                                    <span id="pkg-passenger-label" class="text-dark small fw-medium">{{ $initAdults }} Adult{{ $initAdults > 1 ? 's' : '' }}{{ $initChildren > 0 ? ', ' . $initChildren . ' Child' . ($initChildren > 1 ? 'ren' : '') : '' }}{{ $initInfants > 0 ? ', ' . $initInfants . ' Infant' . ($initInfants > 1 ? 's' : '') : '' }}</span>
                                    <i class="bi bi-chevron-down text-muted"></i>
                                </button>
                                @error('persons')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <input type="hidden" name="adults" id="pkg-adults-input" value="{{ $initAdults }}">
                                <input type="hidden" name="children" id="pkg-children-input" value="{{ $initChildren }}">
                                <input type="hidden" name="infants" id="pkg-infants-input" value="{{ $initInfants }}">
                                <input type="hidden" name="persons" class="package-persons-input" value="{{ $initAdults + $initChildren + $initInfants }}">

                                <div class="shadow-lg border rounded-3 p-3 bg-white d-none position-absolute w-100" id="pkg-passenger-menu" style="z-index:1060; top:78px; left:0;">
                                    @foreach([['id'=>'pkg-adults','label'=>'Adults','sub'=>'Age 12+','init'=>$initAdults,'min'=>1,'max'=>20],['id'=>'pkg-children','label'=>'Children','sub'=>'Age 2-11 yrs','init'=>$initChildren,'min'=>0,'max'=>15],['id'=>'pkg-infants','label'=>'Infants','sub'=>'Age 0-2 yrs','init'=>$initInfants,'min'=>0,'max'=>10]] as $pax)
                                    <div class="d-flex align-items-center justify-content-between {{ !$loop->last ? 'mb-3' : 'mb-2' }}">
                                        <div><span class="text-dark fw-semibold small d-block" style="line-height:1.2;">{{ $pax['label'] }}</span><span class="text-muted" style="font-size:11px;">{{ $pax['sub'] }}</span></div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="passengers-counter-btn pkg-counter-btn" data-pax="{{ $pax['id'] }}" data-action="minus" {{ $pax['init'] <= $pax['min'] ? 'disabled' : '' }}>−</button>
                                            <span class="passengers-counter-value" id="{{ $pax['id'] }}-display">{{ $pax['init'] }}</span>
                                            <button type="button" class="passengers-counter-btn pkg-counter-btn" data-pax="{{ $pax['id'] }}" data-action="plus" {{ $pax['init'] >= $pax['max'] ? 'disabled' : '' }}>+</button>
                                        </div>
                                    </div>
                                    @endforeach
                                    <div class="text-end border-top pt-2 mt-2">
                                        <button type="button" class="btn btn-primary btn-sm rounded-2 px-3 fw-bold" id="pkg-passenger-apply" style="font-size:12px; height:auto; padding:5px 10px;">Apply</button>
                                    </div>
                                </div>
                            </div>

                            {{-- Summary box --}}
                            <div class="gyg-sidebar-summary-box package-online-booking-ui">
                                <h5 class="fw-bold"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Booking Summary</h5>
                                <div class="summary-details">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Package:</span>
                                        <span class="text-dark text-end">{{ Str::limit($package->title, 40) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Duration:</span>
                                        <span class="text-dark">{{ $package->duration }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Travelers:</span>
                                        <span class="text-dark" id="pkg-summary-pax">{{ $initAdults }} Adult{{ $initAdults > 1 ? 's' : '' }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-muted">Travel Date:</span>
                                        <span class="text-dark" id="pkg-summary-date">—</span>
                                    </div>
                                    <div id="pkg-summary-price-lines"></div>
                                    <div class="d-flex justify-content-between d-none" id="pkg-summary-subtotal-row">
                                        <span class="text-muted">Subtotal (excl. tax):</span>
                                        @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'class' => 'text-dark', 'id' => 'pkg-summary-subtotal'])
                                    </div>
                                    <div id="pkg-summary-tax-lines"></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pkg-summary-total-row">
                                    <span class="fw-bold pkg-summary-total-label">Total Price:</span>
                                    @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice(), 'class' => 'fw-bold pkg-summary-total-val', 'id' => 'pkg-summary-total'])
                                </div>
                            </div>

                            {{-- Action buttons --}}
                            <div class="d-grid gap-2 mt-3 package-online-booking-ui">
                                @if($package->inquiry_only)
                                <a href="{{ $waGroupLink }}" target="_blank" rel="noopener noreferrer" class="gyg-btn-continue w-100 text-center text-decoration-none" style="border-radius:10px; background: var(--hk-navy, #012f63);">Send Inquiry</a>
                                @else
                                <button type="submit" class="gyg-btn-continue w-100" style="border-radius:10px; background: var(--hk-navy, #012f63);">Buy Package</button>
                                <button type="button" class="gyg-btn-add-to-cart w-100" id="btn-package-add-to-cart" style="border-radius:10px; color: var(--hk-navy, #012f63) !important; border-color: var(--hk-navy, #012f63);">Add to Cart</button>
                                @endif
                            </div>

                            {{-- WhatsApp group CTA --}}
                            <div class="package-whatsapp-group-ui d-none mt-3">
                                <div class="p-3 rounded-3 mb-3" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                                    <p class="mb-1 small fw-semibold text-success"><i class="bi bi-people-fill me-1"></i>Group of 10+ travellers?</p>
                                    <p class="mb-0 small text-muted">Online booking is for up to 9 persons. Connect on WhatsApp for a custom group quote.</p>
                                </div>
                                <a href="{{ $waGroupLink }}" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center justify-content-center gap-2 w-100 text-white text-decoration-none py-3 rounded-3 fw-bold package-whatsapp-cta" id="package-whatsapp-cta" style="background:#25D366; font-size:0.95rem;">
                                    <i class="bi bi-whatsapp fs-5"></i> Connect on WhatsApp
                                </a>
                            </div>

                            {{-- Benefits --}}
                            <div class="border-top pt-3 mt-3">
                                <div class="gyg-benefit-badge">
                                    <i class="bi bi-check-circle"></i>
                                    <div>
                                        <div class="gyg-benefit-title">Free cancellation</div>
                                        <div class="gyg-benefit-desc">Cancel up to 15 days in advance for a full refund</div>
                                    </div>
                                </div>
                                <div class="gyg-benefit-badge">
                                    <i class="bi bi-calendar-check"></i>
                                    <div>
                                        <div class="gyg-benefit-title">Reserve now &amp; pay later</div>
                                        <div class="gyg-benefit-desc">Book your spot and pay nothing today</div>
                                    </div>
                                </div>
                                <div class="gyg-benefit-badge">
                                    <i class="bi bi-shield-check"></i>
                                    <div>
                                        <div class="gyg-benefit-title">Secure booking</div>
                                        <div class="gyg-benefit-desc">Your information is encrypted and secure</div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if($relatedPackages->count() > 0)
            <div class="mt-5 pt-4 border-top">
                <h2 class="hk-section-title">You may also like</h2>
                <div class="row gy-4">
                    @foreach($relatedPackages as $rp)
                        @include('frontend.partials.activity-card', ['package' => $rp, 'colClass' => 'col-lg-4 col-md-6'])
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
<script>
window.PACKAGE_BOOKING = {
    currency: @json($sym),
    currencyCode: @json($package->currencyCode()),
    basePrice: {{ $package->customerDisplayPrice() }},
    offersBoth: false,
    hasRoutes: false,
    taxes: @json($packageTaxes),
    weekdayOff: @json($package->offDays()),
    maxOnlinePersons: 9,
    personPricing: @json($package->currentPersonPricing() ?: new \stdClass()),
    markupPercent: {{ \App\Support\PriceMarkup::percent() }},
    packageTitle: @json($package->title),
    whatsappUrl: @json($waGroupLink),
    sellerState: @json(\App\Support\IndianStates::sellerState()),
};
window.triggerPkgGallery = function (e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    var firstImg = document.querySelector('.hk-pkg-detail-page .gyg-grid-main');
    if (firstImg) firstImg.click();
};
</script>
<script src="{{ asset('assets/js/gst-tax.js') }}?v=9"></script>
<script src="{{ asset('assets/js/activity-booking.js') }}?v=56"></script>
<script>
(function () {
    /* ── Package-options tab switcher ── */
    var options = document.getElementById('hk-pkg-options');
    if (options) {
        options.querySelectorAll('[data-pkg-option]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-pkg-option');
                options.querySelectorAll('[data-pkg-option]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                options.querySelectorAll('[data-pkg-option-panel]').forEach(function (panel) {
                    panel.classList.toggle('is-active', panel.getAttribute('data-pkg-option-panel') === key);
                });
            });
        });
    }

    /* ── Sticky jump nav ── */
    var jump = document.getElementById('hk-pkg-jump');
    if (jump) {
        var links = Array.prototype.slice.call(jump.querySelectorAll('.hk-pkg-jump__link'));
        var sections = links.map(function (link) { return document.querySelector(link.getAttribute('href')); }).filter(Boolean);
        links.forEach(function (link) {
            link.addEventListener('click', function (e) {
                var target = document.querySelector(link.getAttribute('href'));
                if (!target) return;
                e.preventDefault();
                window.scrollTo({ top: target.getBoundingClientRect().top + window.pageYOffset - 110, behavior: 'smooth' });
            });
        });
        function setActive() {
            var current = sections[0];
            sections.forEach(function (s) { if (s.getBoundingClientRect().top - 140 <= 0) current = s; });
            if (!current) return;
            links.forEach(function (l) { l.classList.toggle('is-active', l.getAttribute('href') === '#' + current.id); });
        }
        window.addEventListener('scroll', setActive, { passive: true });
        setActive();
    }

    /* ── Package passenger dropdown + price sync ── */
    var pkgCfg     = window.PACKAGE_BOOKING || {};
    var maxOnline  = parseInt(pkgCfg.maxOnlinePersons, 10) || 9;
    var pricing    = pkgCfg.personPricing || {};
    var basePrice  = pkgCfg.basePrice || 0;
    var currency   = pkgCfg.currency  || '';
    var currencyCode = pkgCfg.currencyCode || 'THB';

    var trigger   = document.getElementById('pkg-passenger-trigger');
    var menu      = document.getElementById('pkg-passenger-menu');
    var applyBtn  = document.getElementById('pkg-passenger-apply');
    var markup    = (parseFloat(pkgCfg.markupPercent) || 0) / 100;

    if (!trigger || !menu || !applyBtn) return;

    /* open / close */
    trigger.addEventListener('click', function (e) { e.stopPropagation(); menu.classList.toggle('d-none'); });
    document.addEventListener('click', function (e) {
        if (!menu.contains(e.target) && e.target !== trigger) menu.classList.add('d-none');
    });

    /* counter stepper limits */
    var PAX = { 'pkg-adults': { min: 1, max: 20 }, 'pkg-children': { min: 0, max: 15 }, 'pkg-infants': { min: 0, max: 10 } };

    function getDisplay(pax) {
        var el = document.getElementById(pax + '-display');
        return el ? (parseInt(el.textContent, 10) || 0) : 0;
    }

    /* update counter buttons disabled state */
    function refreshButtons(pax, val) {
        var minus = menu.querySelector('[data-pax="' + pax + '"][data-action="minus"]');
        var plus  = menu.querySelector('[data-pax="' + pax + '"][data-action="plus"]');
        if (minus) minus.disabled = val <= PAX[pax].min;
        if (plus)  plus.disabled  = val >= PAX[pax].max;
    }

    /* +/- buttons — update display AND preview price in real-time */
    menu.querySelectorAll('.pkg-counter-btn').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var pax    = btn.getAttribute('data-pax');
            var action = btn.getAttribute('data-action');
            var val    = getDisplay(pax);
            val = action === 'plus' ? Math.min(val + 1, PAX[pax].max) : Math.max(val - 1, PAX[pax].min);
            var el = document.getElementById(pax + '-display');
            if (el) el.textContent = val;
            refreshButtons(pax, val);
            
            /* Real-time label and summary sync */
            syncPassengers();
        });
    });

    function syncPassengers() {
        var a = getDisplay('pkg-adults');
        var c = getDisplay('pkg-children');
        var i = getDisplay('pkg-infants');
        var total = a + c + i;

        /* update trigger label in real-time */
        var label = a + ' Adult' + (a !== 1 ? 's' : '');
        if (c > 0) label += ', ' + c + ' Child' + (c !== 1 ? 'ren' : '');
        if (i > 0) label += ', ' + i + ' Infant' + (i !== 1 ? 's' : '');
        var labelEl = document.getElementById('pkg-passenger-label');
        if (labelEl) labelEl.textContent = label;

        previewTotal();
    }

    /* number formatting */
    function fmt(n) {
        var s = String(Math.round(n));
        return s.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function setHkPrice(el, amount) {
        if (!el) return;
        var rounded = Math.round(amount * 100) / 100;
        var origText = currency + ' ' + fmt(rounded);
        el.classList.add('hk-price');
        el.setAttribute('data-hk-price', String(rounded));
        el.setAttribute('data-hk-currency', currencyCode);
        el.setAttribute('data-hk-original-display', origText);
        el.removeAttribute('data-hk-no-convert');
        el.textContent = origText;
    }

    function refreshCurrency() {
        if (window.hkCurrency && window.hkCurrency.refresh) {
            window.hkCurrency.refresh();
        }
    }

    function makePriceSpan(amount) {
        var span = document.createElement('span');
        span.className = 'text-dark hk-price';
        setHkPrice(span, amount);
        return span;
    }

    /* Group-total from Person Count Pricing — values are TOTAL for that group, not per-person */
    function baseSubtotal(a, c, i) {
        var persons = a + c + i;
        var key = String(persons);
        var rates = pricing[key];

        if (rates && typeof rates === 'object') {
            var weighted = (a * (parseFloat(rates.adult) || 0)) +
                           (c * (parseFloat(rates.child) || 0)) +
                           (i * (parseFloat(rates.infant) || 0));
            return persons > 0 ? weighted / persons : weighted;
        }
        if (pricing[key] != null && pricing[key] !== '') {
            var flat = parseFloat(pricing[key]);
            if (!isNaN(flat)) return flat;
        }
        /* fallback: basePrice already includes 4% markup */
        return null;
    }

    function currentRates(persons) {
        var rates = pricing[String(persons)];
        return (rates && typeof rates === 'object') ? rates : null;
    }

    function applyTaxes(subtotal) {
        var taxes = pkgCfg.taxes || [];
        if (window.HkGstTax) {
            var result = window.HkGstTax.calculateTaxes(
                taxes,
                subtotal,
                window.HkGstTax.getBillingState(),
                pkgCfg.sellerState || window.HkGstTax.getSellerState()
            );
            return {
                taxAmount: result.tax_amount,
                breakdown: result.breakdown,
                total: result.total,
            };
        }
        var breakdown = [];
        var taxAmount = 0;
        taxes.forEach(function (t) {
            var pct = parseFloat(t.percentage) || 0;
            var amt = Math.round(subtotal * pct / 100 * 100) / 100;
            taxAmount += amt;
            breakdown.push({ name: t.name || 'Tax', percentage: pct, amount: amt });
        });
        return {
            taxAmount: Math.round(taxAmount * 100) / 100,
            breakdown: breakdown,
            total: Math.round((subtotal + taxAmount) * 100) / 100
        };
    }

    function renderPriceLines(a, c, i, rates, subtotal) {
        var box = document.getElementById('pkg-summary-price-lines');
        if (!box) return;
        box.innerHTML = '';

        function addRow(label, amount) {
            var row = document.createElement('div');
            row.className = 'd-flex justify-content-between';
            var labelEl = document.createElement('span');
            labelEl.className = 'text-muted';
            labelEl.textContent = label;
            row.appendChild(labelEl);
            row.appendChild(makePriceSpan(amount));
            box.appendChild(row);
        }

        if (rates) {
            if (c === 0 && i === 0 && a > 0) {
                addRow('Adults (' + a + ')', subtotal);
            } else if (a === 0 && i === 0 && c > 0) {
                addRow('Children (' + c + ')', subtotal);
            } else if (a === 0 && c === 0 && i > 0) {
                addRow('Infants (' + i + ')', subtotal);
            } else {
                var persons = a + c + i;
                if (a > 0) addRow('Adults (' + a + ')', (a / persons) * (parseFloat(rates.adult) || 0));
                if (c > 0) addRow('Children (' + c + ')', (c / persons) * (parseFloat(rates.child) || 0));
                if (i > 0) addRow('Infants (' + i + ')', (i / persons) * (parseFloat(rates.infant) || 0));
            }
        } else {
            var unit = personsSafe(a, c, i) > 0 ? subtotal / personsSafe(a, c, i) : subtotal;
            addRow('Per person', unit);
        }
    }

    function personsSafe(a, c, i) { return a + c + i; }

    function renderTaxLines(subtotal, taxResult) {
        var subtotalRow = document.getElementById('pkg-summary-subtotal-row');
        var subtotalEl  = document.getElementById('pkg-summary-subtotal');
        var container   = document.getElementById('pkg-summary-tax-lines');
        if (!container) return;

        container.innerHTML = '';
        if (!taxResult.breakdown.length) {
            if (subtotalRow) subtotalRow.classList.add('d-none');
            return;
        }
        if (subtotalRow) subtotalRow.classList.remove('d-none');
        setHkPrice(subtotalEl, subtotal);

        taxResult.breakdown.forEach(function (line) {
            var row = document.createElement('div');
            row.className = 'd-flex justify-content-between';
            var label = document.createElement('span');
            label.className = 'text-muted';
            label.textContent = line.name + ' (' + line.percentage + '%)';
            row.appendChild(label);
            row.appendChild(makePriceSpan(line.amount));
            container.appendChild(row);
        });
    }

    /* commit changes when Apply is clicked or when previewing if total exceeds limit */
    function updateBookingUI(total) {
        var onlineUi   = document.querySelectorAll('.package-online-booking-ui');
        var waUi       = document.querySelector('.package-whatsapp-group-ui');
        var waCta      = document.getElementById('package-whatsapp-cta');
        var confirmBtn = document.querySelector('.gyg-btn-continue');
        var cartBtn    = document.getElementById('btn-package-add-to-cart');
        
        var isGroup = total > maxOnline;
        
        onlineUi.forEach(function (el) { el.classList.toggle('d-none', isGroup); });
        if (waUi)       waUi.classList.toggle('d-none', !isGroup);
        if (confirmBtn) confirmBtn.disabled = isGroup;
        if (cartBtn)    cartBtn.disabled    = isGroup;
        
        if (isGroup && waCta && pkgCfg.whatsappUrl) {
            try {
                var url = new URL(pkgCfg.whatsappUrl);
                url.searchParams.set('text', 'Hi, I want to book "' + (pkgCfg.packageTitle || 'this package') + '" for ' + total + ' persons. Please share a custom quote.');
                waCta.href = url.toString();
            } catch (e) {}
        }
    }

    /* Person pricing rates are final. Formula: selected pax rates + taxes. Child rate only if children > 0. */
    function previewTotal() {
        var a = getDisplay('pkg-adults');
        var c = getDisplay('pkg-children');
        var i = getDisplay('pkg-infants');
        var persons = a + c + i;
        var rates = currentRates(persons);

        var raw = baseSubtotal(a, c, i);
        var subtotal = raw === null
            ? (basePrice * persons)
            : window.HkGstTax.groupSubtotal(raw, persons);

        var unit = persons > 0 ? subtotal / persons : subtotal;
        var taxResult = applyTaxes(subtotal);
        var grandTotal = taxResult.total;

        renderPriceLines(a, c, i, rates, subtotal);
        renderTaxLines(subtotal, taxResult);

        setHkPrice(document.getElementById('pkg-summary-total'), grandTotal);
        setHkPrice(document.getElementById('package-unit-price'), unit);
        
        var summaryPaxEl = document.getElementById('pkg-summary-pax');
        if (summaryPaxEl) {
            var label = a + ' Adult' + (a !== 1 ? 's' : '');
            if (c > 0) label += ', ' + c + ' Child' + (c !== 1 ? 'ren' : '');
            if (i > 0) label += ', ' + i + ' Infant' + (i !== 1 ? 's' : '');
            summaryPaxEl.textContent = label;
        }

        updateBookingUI(persons);
        refreshCurrency();
    }

    /* commit changes when Apply is clicked */
    function applyPassengers() {
        var a = getDisplay('pkg-adults');
        var c = getDisplay('pkg-children');
        var i = getDisplay('pkg-infants');
        var total = a + c + i;

        /* write to hidden inputs */
        document.getElementById('pkg-adults-input').value   = a;
        document.getElementById('pkg-children-input').value = c;
        document.getElementById('pkg-infants-input').value  = i;
        var personsEl = document.querySelector('.package-persons-input');
        if (personsEl) personsEl.value = total;

        /* already handled by syncPassengers/previewTotal, but ensure consistency */
        previewTotal();

        menu.classList.add('d-none');
    }

    applyBtn.addEventListener('click', applyPassengers);

    /* form submit sync safety */
    var bookForm = document.querySelector('.package-book-form');
    if (bookForm) {
        bookForm.addEventListener('submit', function (e) {
            var adults   = getDisplay('pkg-adults');
            var children = getDisplay('pkg-children');
            var infants  = getDisplay('pkg-infants');
            var total    = adults + children + infants;
            
            if (total > maxOnline) {
                e.preventDefault();
                var waCta = document.getElementById('package-whatsapp-cta');
                if (waCta) window.open(waCta.href, '_blank');
                return;
            }
            
            /* last sync before submit */
            document.getElementById('pkg-adults-input').value   = adults;
            document.getElementById('pkg-children-input').value = children;
            document.getElementById('pkg-infants-input').value  = infants;
            var personsEl = document.querySelector('.package-persons-input');
            if (personsEl) personsEl.value = total;

            var currencyField = bookForm.querySelector('[name="display_currency_code"]');
            if (currencyField && window.hkCurrency && window.hkCurrency.getActive) {
                currencyField.value = window.hkCurrency.getActive() || currencyField.value || currencyCode;
            }
        });
    }

    /* ── Travel date → summary ── */
    var dateInput   = document.querySelector('[name="travel_date"]');
    var summaryDate = document.getElementById('pkg-summary-date');
    if (dateInput && summaryDate) {
        dateInput.addEventListener('change', function () {
            var d = new Date(dateInput.value);
            summaryDate.textContent = isNaN(d.getTime()) ? '—' : d.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
        });
    }

    /* initialise display */
    document.querySelectorAll('.js-billing-state').forEach(function (select) {
        select.addEventListener('change', previewTotal);
    });
    previewTotal();
})();
</script>
@endsection
@endif
