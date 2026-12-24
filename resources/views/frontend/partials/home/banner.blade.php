@php
    $heroSlides = \App\Support\PageSettings::heroSlidesForDisplay();
    $heroIsSlider = \App\Support\PageSettings::heroBannerIsSlider();
@endphp
@if(count($heroSlides) > 0)
<div class="home1-banner-section">
    <div class="banner-video-area {{ $heroIsSlider ? 'banner-video-area--slider' : '' }}">
        @if($heroIsSlider)
            <div class="swiper home1-hero-banner-slider">
                <div class="swiper-wrapper">
                    @foreach($heroSlides as $slide)
                        <div class="swiper-slide">
                            @include('frontend.partials.home.banner-slide', ['slide' => $slide])
                        </div>
                    @endforeach
                </div>
                <div class="swiper-pagination hero-banner-pagination"></div>
            </div>
            <div class="slider-btn-grp hero-banner-slider-nav d-none d-md-flex">
                <div class="slider-btn home1-hero-banner-prev" aria-label="Previous slide">
                    <i class="bi bi-arrow-left"></i>
                </div>
                <div class="slider-btn home1-hero-banner-next" aria-label="Next slide">
                    <i class="bi bi-arrow-right"></i>
                </div>
            </div>
        @else
            @include('frontend.partials.home.banner-slide', ['slide' => $heroSlides[0]])
        @endif
    </div>
    <div class="banner-content-wrap">
        <div class="container">
            <div class="banner-content text-center wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                @if(\App\Support\PageSettings::get('hero_tagline'))
                <span class="section-sub-title">{{ \App\Support\PageSettings::get('hero_tagline') }}</span>
                @endif
                <h1>{{ \App\Support\PageSettings::get('hero_title', 'Explore the World with Expert Guides') }}</h1>
                <p>{{ \App\Support\PageSettings::get('hero_subtitle', 'Find perfect travel packages tailored to your dream destination.') }}</p>
            </div>
        </div>
    </div>
</div>
@endif
