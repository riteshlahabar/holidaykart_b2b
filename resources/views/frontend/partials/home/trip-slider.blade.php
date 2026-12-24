@if(isset($recentPackages) && $recentPackages->count() > 0)
<div class="home1-trip-slider-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_trip_title', 'Dream Destinations Await') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_trip_subtitle', 'Handpicked trips for your next adventure.') }}</p>
                </div>
            </div>
        </div>
        <div class="row mb-40">
            <div class="col-lg-12">
                <div class="swiper home1-trip-slider">
                    <div class="swiper-wrapper">
                        @foreach($recentPackages as $package)
                        <div class="swiper-slide">
                            @include('frontend.partials.package-card', [
                                'package' => $package,
                                'inSlider' => true,
                                'compact' => true,
                            ])
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="row"><div class="col-lg-12 d-flex justify-content-center"><div class="swiper-pagination2 paginations"></div></div></div>
    </div>
</div>
@endif
