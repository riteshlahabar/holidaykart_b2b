@extends('layouts.frontend')

@section('title', $hotel->name . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', Str::limit(strip_tags($hotel->description ?? $hotel->name), 160))

@php
    $galleryImages = collect($hotel->gallery_list);
    if ($galleryImages->isEmpty() && $hotel->featured_image) {
        $galleryImages = collect([$hotel->featured_image]);
    }
    $amenities = $hotel->amenities_list;
    $amenityGroups = collect($amenities)->chunk(max(1, (int) ceil(count($amenities) / 3)))->values();
    $description = trim(strip_tags($hotel->description ?? ''));
    if (in_array(strtolower($description), ['hotel description', 'description', ''], true)) {
        $description = '';
    }
    $rating = (int) round($hotel->rating ?? 0);
    $checkIcon = '<svg width="10" height="10" viewBox="0 0 10 10" xmlns="http://www.w3.org/2000/svg"><path d="M9.61933 3.0722L4.05903 8.6355C3.97043 8.7211 3.85813 8.7655 3.74593 8.7655C3.68772 8.76559 3.63008 8.75415 3.57632 8.73184C3.52256 8.70952 3.47376 8.67678 3.43272 8.6355L0.380725 5.5835C0.206425 5.4121 0.206425 5.1315 0.380725 4.9572L1.45912 3.8758C1.62462 3.7104 1.92002 3.7104 2.08552 3.8758L3.74593 5.5362L7.91463 1.3645C7.95569 1.32334 8.00445 1.29068 8.05814 1.26837C8.11183 1.24606 8.16939 1.23455 8.22753 1.2345C8.34563 1.2345 8.45792 1.2818 8.54063 1.3645L9.61903 2.446C9.79363 2.6203 9.79363 2.9009 9.61933 3.0722Z"/></svg>';
    $whatsapp = 'https://wa.me/' . preg_replace('/[^0-9]/', '', \App\Models\Setting::get('contact_phone', '+916289684135')) . '?text=' . urlencode('Hi, I am interested in ' . $hotel->name);
@endphp

@section('content')

    <div class="breadcrumb-section four">
        <div class="container">
            <div class="banner-content">
                <ul class="breadcrumb-list">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('hotels') }}">Hotels</a></li>
                    <li>{{ $hotel->name }}</li>
                </ul>
                @if($rating > 0)
                <div class="rating-area">
                    <ul class="star">
                        @for($i = 1; $i <= 5; $i++)
                        <li><i class="bi bi-star{{ $i <= $rating ? '-fill' : '' }}"></i></li>
                        @endfor
                    </ul>
                    <span>{{ $rating }} Star Hotel</span>
                </div>
                @endif
                <h1>{{ $hotel->name }}</h1>
                <div class="location-area">
                    <div class="location">
                        <svg width="14" height="14" viewBox="0 0 14 14" xmlns="http://www.w3.org/2000/svg"><path d="M6.83615 0C3.77766 0 1.28891 2.48879 1.28891 5.54892C1.28891 7.93837 4.6241 11.8351 6.05811 13.3994C6.25669 13.6175 6.54154 13.7411 6.83615 13.7411C7.13076 13.7411 7.41561 13.6175 7.6142 13.3994C9.04821 11.8351 12.3834 7.93833 12.3834 5.54892C12.3834 2.48879 9.89464 0 6.83615 0Z"/><path d="M6.83618 8.54554C8.4624 8.54554 9.7807 7.22723 9.7807 5.60102C9.7807 3.9748 8.4624 2.65649 6.83618 2.65649C5.20997 2.65649 3.89166 3.9748 3.89166 5.60102C3.89166 7.22723 5.20997 8.54554 6.83618 8.54554Z"/></svg>
                        <span>{{ $hotel->location }}</span>
                    </div>
                    @if($hotel->price)
                    <span class="batch"><span>From <strong>₹{{ number_format($hotel->price) }}</strong> / night</span></span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($galleryImages->isNotEmpty())
    <div class="hotel-dt-gallery-section mb-100">
        <div class="container">
            <div class="room-img-group">
                <div class="row g-2">
                    <div class="col-lg-6">
                        <div class="gallery-img-wrap">
                            <div class="swiper hotel-dt-gallery-slider">
                                <div class="swiper-wrapper">
                                    @foreach($galleryImages as $img)
                                    <div class="swiper-slide">
                                        <img src="{{ asset($img) }}" alt="{{ $hotel->name }}">
                                    </div>
                                    @endforeach
                                </div>
                                <div class="slider-btn-grp">
                                    <div class="slider-btn hotel-dt-gallery-slider-prev">
                                        <svg width="12" height="12" viewBox="0 0 12 12" xmlns="http://www.w3.org/2000/svg"><path d="M4.84554 6.00254L9.33471 1.51317C9.45832 1.38985 9.52632 1.22498 9.52632 1.04917C9.52632 0.873268 9.45832 0.708488 9.33471 0.584976L8.94135 0.191805C8.81793 0.0680975 8.65295 0 8.47715 0C8.30134 0 8.13656 0.0680975 8.01305 0.191805L2.66798 5.53678C2.54398 5.66068 2.47608 5.82624 2.47657 6.00224C2.47608 6.17902 2.54388 6.34439 2.66798 6.46839L8.00808 11.8082C8.13159 11.9319 8.29637 12 8.47227 12C8.64808 12 8.81286 11.9319 8.93647 11.8082L9.32973 11.415C9.58564 11.1591 9.58564 10.7425 9.32973 10.4867L4.84554 6.00254Z"/></svg>
                                    </div>
                                    <div class="slider-btn hotel-dt-gallery-slider-next">
                                        <svg width="12" height="12" viewBox="0 0 12 12" xmlns="http://www.w3.org/2000/svg"><path d="M7.15446 6.00254L2.66529 1.51317C2.54168 1.38985 2.47368 1.22498 2.47368 1.04917C2.47368 0.873268 2.54168 0.708488 2.66529 0.584976L3.05865 0.191805C3.18207 0.0680975 3.34705 0 3.52285 0C3.69866 0 3.86344 0.0680975 3.98695 0.191805L9.33202 5.53678C9.45602 5.66068 9.52392 5.82624 9.52343 6.00224C9.52392 6.17902 9.45612 6.34439 9.33202 6.46839L3.99192 11.8082C3.86841 11.9319 3.70363 12 3.52773 12C3.35192 12 3.18714 11.9319 3.06353 11.8082L2.67027 11.415C2.41436 11.1591 2.41436 10.7425 2.67027 10.4867L7.15446 6.00254Z"/></svg>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="row g-2">
                            @foreach($galleryImages->slice(1, 2) as $img)
                            <div class="col-6">
                                <div class="gallery-img-wrap">
                                    <a data-fancybox="gallery-01" href="{{ asset($img) }}">
                                        <img src="{{ asset($img) }}" alt="{{ $hotel->name }}">
                                    </a>
                                </div>
                            </div>
                            @endforeach
                            @php $extra = $galleryImages->slice(3); @endphp
                            @if($extra->isNotEmpty())
                            <div class="col-6">
                                <div class="gallery-img-wrap two active">
                                    <img src="{{ asset($extra->first()) }}" alt="{{ $hotel->name }}">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="gallery-img-wrap two active">
                                    <img src="{{ asset($extra->get(1, $galleryImages->last())) }}" alt="{{ $hotel->name }}">
                                    @if($galleryImages->count() > 4)
                                    <button type="button" class="StartSlideShowFirstImage"><i class="bi bi-plus-lg"></i> View More Images</button>
                                    @endif
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="others-image-wrap d-none">
        @foreach($galleryImages as $img)
        <a href="{{ asset($img) }}" data-fancybox="images"></a>
        @endforeach
    </div>
    @endif

    <div class="hotel-details-page mb-100">
        <div class="container">
            <div class="row justify-content-between gy-5">
                <div class="col-xl-7 col-lg-8">
                    <div class="hotel-details-wrapper">
                        <div class="hotel-dt-description-area mb-50">
                            <h4>Hotel Overview</h4>
                            @if($description)
                                @foreach(preg_split('/\r\n|\r|\n/', $description) as $paragraph)
                                    @if(trim($paragraph))<p>{{ $paragraph }}</p>@endif
                                @endforeach
                            @else
                                <p>Discover a comfortable stay at <strong>{{ $hotel->name }}</strong> in {{ $hotel->location }}. Contact our team for availability and custom travel packages.</p>
                            @endif
                        </div>

                        @if(count($amenities) > 0)
                        <div class="hotel-dt-facilities-area mb-50">
                            <h4>Highlights Facilities</h4>
                            <div class="facilities-wrap">
                                @foreach($amenityGroups as $groupIndex => $group)
                                <div class="single-facilities">
                                    <h6>
                                        <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg"><path d="M17.9848 13.8341L17.0168 7.61513C16.9561 7.21675 16.7543 6.85344 16.4481 6.59139C16.142 6.32934 15.7519 6.18601 15.3489 6.1875H14.625C14.625 3.897 12.9038 2.00475 10.6875 1.72631V1.125C10.6875 0.975816 10.6282 0.832742 10.5227 0.727253C10.4173 0.621763 10.2742 0.5625 10.125 0.5625C9.97582 0.5625 9.83274 0.621763 9.72725 0.727253C9.62176 0.832742 9.5625 0.975816 9.5625 1.125V1.72631C7.34625 2.00475 5.625 3.897 5.625 6.1875H4.40663L3.53363 1.386C3.46333 0.997026 3.25858 0.645121 2.95517 0.391778C2.65175 0.138436 2.26896 -0.000233978 1.87369 2.96358e-07H0.5625C0.413316 2.96358e-07 0.270242 0.0592635 0.164752 0.164753C0.0592632 0.270242 0 0.413316 0 0.5625C0 0.711685 0.0592632 0.854759 0.164752 0.960248C0.270242 1.06574 0.413316 1.125 0.5625 1.125H1.87369C2.14538 1.125 2.37825 1.31963 2.42719 1.58681L3.36713 6.75563L2.26294 13.8499C2.23931 14.0361 2.24719 14.2262 2.286 14.4135C2.412 15.0306 2.8935 15.5076 3.501 15.678C3.41828 15.8793 3.37549 16.0948 3.375 16.3125C3.375 17.2429 4.13212 18 5.0625 18C5.99288 18 6.75 17.2429 6.75 16.3125C6.75 16.1061 6.70781 15.9109 6.63975 15.7281C6.97737 15.6763 7.29126 15.5231 7.53975 15.2887C7.85025 15.579 8.253 15.75 8.685 15.75H11.5656C11.9976 15.75 12.3997 15.579 12.7108 15.2887C12.9566 15.5188 13.2677 15.6763 13.6108 15.7281C13.5392 15.9147 13.5016 16.1126 13.5 16.3125C13.5 17.2429 14.2571 18 15.1875 18C16.1179 18 16.875 17.2429 16.875 16.3125C16.875 16.0881 16.8289 15.8743 16.749 15.678C17.3565 15.5076 17.838 15.0306 17.964 14.4141C18.0028 14.2262 18.0107 14.0361 17.9848 13.8341Z"/></svg>
                                        {{ $groupIndex === 0 ? 'General Amenities' : ($groupIndex === 1 ? 'Room Amenities' : 'More Amenities') }}
                                    </h6>
                                    <ul class="facilities-list">
                                        @foreach($group as $amenity)
                                        <li>{!! $checkIcon !!} {{ $amenity }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4">
                    <div class="booking-area sticky-top" id="scroll-section" style="top: 100px;">
                        <h4>Book This Hotel</h4>
                        <div class="pricing-and-booking-area">
                            @if($hotel->price)
                            <div class="price-area mb-3">
                                <span>Starting from</span>
                                <h3>₹{{ number_format($hotel->price) }} <small>/ night</small></h3>
                            </div>
                            @endif
                            <p class="mb-4">Contact us to check availability, room options, and package deals including this hotel.</p>
                            <a href="{{ route('contact') }}?subject={{ urlencode('Inquiry: ' . $hotel->name) }}" class="primary-btn1 w-100 d-block text-center mb-3">
                                <span>Send Inquiry</span><span>Send Inquiry</span>
                            </a>
                            <a href="{{ $whatsapp }}" class="primary-btn1 two w-100 d-block text-center" target="_blank" rel="noopener">
                                <span><i class="bi bi-whatsapp me-2"></i> WhatsApp Us</span>
                                <span><i class="bi bi-whatsapp me-2"></i> WhatsApp Us</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            @if($relatedHotels->count() > 0)
            <div class="related-hotels mt-80 pt-5 border-top">
                <div class="section-title mb-40"><h3>Similar Hotels Nearby</h3></div>
                <div class="row gy-4">
                    @foreach($relatedHotels as $rh)
                    <div class="col-lg-4 col-md-6">
                        <div class="package-card">
                            <div class="package-img-wrap">
                                <a href="{{ route('hotels.details', $rh->slug) }}" class="package-img">
                                    <img src="{{ asset($rh->featured_image ?: 'assets/img/home1/hotel-img1.jpg') }}" alt="{{ $rh->name }}">
                                </a>
                            </div>
                            <div class="package-content">
                                <h5><a href="{{ route('hotels.details', $rh->slug) }}">{{ $rh->name }}</a></h5>
                                <div class="location-and-time">
                                    <div class="location"><i class="bi bi-geo-alt me-1"></i>{{ $rh->location }}</div>
                                </div>
                                @if($rh->price)
                                <div class="price-area mt-2"><span>From ₹{{ number_format($rh->price) }}/night</span></div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Swiper !== 'undefined' && document.querySelector('.hotel-dt-gallery-slider')) {
        new Swiper('.hotel-dt-gallery-slider', {
            slidesPerView: 1,
            loop: {{ $galleryImages->count() > 1 ? 'true' : 'false' }},
            navigation: {
                nextEl: '.hotel-dt-gallery-slider-next',
                prevEl: '.hotel-dt-gallery-slider-prev',
            },
        });
    }
    document.querySelectorAll('.StartSlideShowFirstImage').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var first = document.querySelector('.others-image-wrap a[data-fancybox="images"]');
            if (first) first.click();
        });
    });
});
</script>
@endsection
