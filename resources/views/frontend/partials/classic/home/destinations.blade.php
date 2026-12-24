{{-- Classic destinations: static magazine grid (not modern swiper) --}}
<section class="hkc-section hkc-destinations">
    <div class="container">
        <header class="hkc-section__head">
            <span class="hkc-section__eyebrow">Where next</span>
            <h2>{{ \App\Support\PageSettings::get('home_destinations_title', 'Trendy Travel Locations') }}</h2>
            <p>{{ \App\Support\PageSettings::get('home_destinations_subtitle', 'Explore our most popular destinations loved by travellers worldwide.') }}</p>
        </header>

        @if(isset($destinations) && $destinations->count() > 0)
            <div class="hkc-dest-grid">
                @foreach($destinations->take(6) as $dest)
                    <a href="{{ route('destinations.details', $dest->slug) }}" class="hkc-dest-card {{ $loop->first ? 'hkc-dest-card--feature' : '' }}">
                        <img src="{{ asset($dest->featured_image ?: 'assets/img/home1/destination-img1.jpg') }}" alt="{{ $dest->name }}">
                        <div class="hkc-dest-card__body">
                            <h3>{{ $dest->name }}</h3>
                            <span>{{ $dest->country }} · {{ $dest->packages_count ?? 0 }} tours</span>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="hkc-section__foot">
                <a href="{{ route('destinations') }}" class="hkc-btn hkc-btn--outline">All Destinations</a>
            </div>
        @endif
    </div>
</section>
