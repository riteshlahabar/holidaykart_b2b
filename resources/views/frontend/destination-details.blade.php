@extends('layouts.frontend')

@section('title', ($destination->seo_title ?? $destination->name . ', ' . $destination->country) . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', $destination->seo_description ?? Str::limit(strip_tags($destination->description ?? ''), 160))

@section('content')

    {{-- Gallery Slider --}}
    @if($destination->gallery && count($destination->gallery) > 0)
    <div class="destination-details-gallery-section mb-50">
        <div class="swiper destination-details-gallery-slider">
            <div class="swiper-wrapper">
                @foreach($destination->gallery as $img)
                <div class="swiper-slide">
                    <img src="{{ asset($img) }}" alt="{{ $destination->name }}" style="width:100%; height:450px; object-fit:cover;">
                </div>
                @endforeach
            </div>
        </div>
        <div class="slider-btn-grp two">
            <div class="slider-btn destination-dt-gallery-slider-prev">
                <svg width="22" height="22" viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"><g><path fill-rule="evenodd" clip-rule="evenodd" d="M0 10.0571H22V11.9428H0V10.0571Z"/><path fill-rule="evenodd" clip-rule="evenodd" d="M0.942857 11.9429C5.3768 11.9429 9.00115 8.0432 9.00115 3.88457V2.94171H7.11543V3.88457C7.11543 7.04251 4.29566 10.0571 0.942857 10.0571H0V11.9429H0.942857Z"/><path fill-rule="evenodd" clip-rule="evenodd" d="M0.942857 10.0571C5.3768 10.0571 9.00115 13.9568 9.00115 18.1154V19.0583H7.11543V18.1154C7.11543 14.9587 4.29566 11.9428 0.942857 11.9428H0V10.0571H0.942857Z"/></g></svg>
            </div>
            <div class="slider-btn destination-dt-gallery-slider-next">
                <svg width="22" height="22" viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"><g><path fill-rule="evenodd" clip-rule="evenodd" d="M22 10.0571H-5.72205e-06V11.9428H22V10.0571Z"/><path fill-rule="evenodd" clip-rule="evenodd" d="M21.0571 11.9429C16.6232 11.9429 12.9989 8.0432 12.9989 3.88457V2.94171H14.8846V3.88457C14.8846 7.04251 17.7043 10.0571 21.0571 10.0571H22V11.9429H21.0571Z"/><path fill-rule="evenodd" clip-rule="evenodd" d="M21.0571 10.0571C16.6232 10.0571 12.9989 13.9568 12.9989 18.1154V19.0583H14.8846V18.1154C14.8846 14.9587 17.7043 11.9428 21.0571 11.9428H22V10.0571H21.0571Z"/></g></svg>
            </div>
        </div>
    </div>
    @elseif($destination->image)
    <div class="mb-50">
        <img src="{{ asset($destination->image) }}" alt="{{ $destination->name }}" style="width:100%; height:400px; object-fit:cover;">
    </div>
    @endif

    {{-- Destination Details Section --}}
    <div class="destination-details-section mb-100">
        <div class="container">

            {{-- Breadcrumb --}}
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('destinations') }}">Destinations</a></li>
                    <li class="breadcrumb-item active">{{ $destination->name }}</li>
                </ol>
            </nav>

            <div class="row justify-content-center mb-60 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="col-lg-10">
                    <div class="destination-details-content">
                        <h2>{{ $destination->name }}, {{ $destination->country }}</h2>

                        <ul class="destination-info">
                            @if($destination->capital)
                            <li>
                                <div class="content"><span>Capital -</span> {{ $destination->capital }}</div>
                            </li>
                            @endif
                            @if($destination->currency)
                            <li>
                                <div class="content"><span>Currency -</span> {{ $destination->currency }}</div>
                            </li>
                            @endif
                            @if($destination->language)
                            <li>
                                <div class="content"><span>Language -</span> {{ $destination->language }}</div>
                            </li>
                            @endif
                            @if($destination->best_time)
                            <li>
                                <div class="content"><span>Best Time -</span> {{ $destination->best_time }}</div>
                            </li>
                            @endif
                        </ul>

                        @if($destination->description)
                        <div class="destination-description mt-4" style="line-height:1.8;">
                            {!! nl2br(e($destination->description)) !!}
                        </div>
                        @endif

                        <div class="d-flex gap-3 mt-4">
                            <a href="{{ route('packages') }}?keyword={{ urlencode($destination->name) }}" class="primary-btn1">
                                <span>View Packages <i class="bi bi-arrow-right ms-2"></i></span>
                                <span>View Packages <i class="bi bi-arrow-right ms-2"></i></span>
                            </a>
                            <a href="{{ route('contact') }}" class="primary-btn1 two transparent">
                                <span>Plan My Trip <i class="bi bi-arrow-right ms-2"></i></span>
                                <span>Plan My Trip <i class="bi bi-arrow-right ms-2"></i></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Related Packages --}}
            @if($packages->count() > 0)
            <div class="related-packages-section mt-60">
                <div class="section-title text-center mb-50">
                    <h3>Packages to {{ $destination->name }}</h3>
                    <p>Choose from our handpicked packages for {{ $destination->name }}.</p>
                </div>
                <div class="row gy-4">
                    @foreach($packages as $package)
                    <div class="col-lg-4 col-md-6">
                        <div class="package-card">
                            <div class="package-img-wrap">
                                <a href="{{ route('packages.details', $package->slug) }}" class="package-img">
                                    @if($package->featured_image)
                                        <img src="{{ asset($package->featured_image) }}" alt="{{ $package->title }}">
                                    @else
                                        <img src="{{ asset('assets/img/home1/tour-package-img1.jpg') }}" alt="{{ $package->title }}">
                                    @endif
                                </a>
                                @if($package->featured)
                                <div class="batch"><span>Featured</span></div>
                                @endif
                            </div>
                            <div class="package-content">
                                <h5><a href="{{ route('packages.details', $package->slug) }}">{{ $package->title }}</a></h5>
                                <div class="location-and-time">
                                    <div class="location">
                                        <i class="bi bi-geo-alt"></i> {{ $package->location }}
                                    </div>
                                    <span>{{ $package->duration }}</span>
                                </div>
                                <div class="btn-and-price-area">
                                    <a href="{{ route('packages.details', $package->slug) }}" class="primary-btn1">
                                        <span>Book Now</span><span>Book Now</span>
                                    </a>
                                    <div class="price-area">
                                        <h6>Per Person</h6>
                                        @include('frontend.partials.hk-price', ['package' => $package, 'amount' => $package->customerDisplayPrice()])
                                    </div>
                                </div>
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
