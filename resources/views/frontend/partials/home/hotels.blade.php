@if(isset($hotels) && $hotels->count() > 0)
<div class="home1-travel-package-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_hotels_title', 'Featured Hotels') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_hotels_subtitle', 'Handpicked stays for a comfortable holiday.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-4">
            @foreach($hotels as $hotel)
            <div class="col-lg-4 col-md-6 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="package-card">
                    <div class="package-img-wrap">
                        <a href="{{ route('hotels.details', $hotel->slug) }}" class="package-img">
                            <img src="{{ asset($hotel->featured_image ?: 'assets/img/home1/hotel-img1.jpg') }}" alt="{{ $hotel->name }}">
                        </a>
                    </div>
                    <div class="package-content">
                        <h5><a href="{{ route('hotels.details', $hotel->slug) }}">{{ $hotel->name }}</a></h5>
                        <div class="location-and-time">
                            <div class="location"><i class="bi bi-geo-alt me-1"></i>{{ $hotel->location }}</div>
                        </div>
                        @if($hotel->price)
                        <div class="btn-and-price-area">
                            <a href="{{ route('hotels.details', $hotel->slug) }}" class="primary-btn1">
                                <span>View Hotel</span><span>View Hotel</span>
                            </a>
                            <div class="price-area">
                                <h6>Per Night</h6>
                                <span>₹{{ number_format($hotel->price) }}</span>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('hotels') }}" class="primary-btn1">
                <span>View All Hotels</span><span>View All Hotels</span>
            </a>
        </div>
    </div>
</div>
@endif
