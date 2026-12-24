{{-- Classic packages strip: newspaper-style rows --}}
<section class="hkc-section hkc-packages">
    <div class="container">
        <header class="hkc-section__head">
            <span class="hkc-section__eyebrow">Handpicked</span>
            <h2>{{ \App\Support\PageSettings::get('home_packages_title', 'Featured Holiday Packages') }}</h2>
            <p>{{ \App\Support\PageSettings::get('home_packages_subtitle', 'Curated itineraries with transparent pricing.') }}</p>
        </header>

        @if(isset($featuredPackages) && $featuredPackages->count() > 0)
            <div class="hkc-pack-list">
                @foreach($featuredPackages->take(4) as $package)
                    <article class="hkc-pack-row">
                        <a href="{{ route('packages.details', $package->slug) }}" class="hkc-pack-row__media">
                            <img src="{{ asset($package->featured_image ?: 'assets/img/home1/package-card-img1.jpg') }}" alt="{{ $package->title }}">
                        </a>
                        <div class="hkc-pack-row__body">
                            <span class="hkc-pack-row__meta">{{ $package->location ?? 'Holiday' }} @if($package->duration) · {{ $package->duration }} @endif</span>
                            <h3><a href="{{ route('packages.details', $package->slug) }}">{{ $package->title }}</a></h3>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($package->short_description ?? $package->description ?? ''), 140) }}</p>
                            <div class="hkc-pack-row__foot">
                                <span class="hkc-pack-row__price">
                                    @include('frontend.partials.hk-price', ['amount' => $package->withPriceChange((float) $package->price), 'package' => $package])
                                </span>
                                <a href="{{ route('packages.details', $package->slug) }}" class="hkc-btn hkc-btn--solid hkc-btn--sm">View Details</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="hkc-section__foot">
                <a href="{{ route('packages') }}" class="hkc-btn hkc-btn--outline">Browse All Packages</a>
            </div>
        @endif
    </div>
</section>
