{{-- Classic home hero: split editorial layout (not modern full-bleed video banner) --}}
@php
    $heroSlides = \App\Support\PageSettings::heroSlidesForDisplay();
    $heroMedia = $heroSlides[0] ?? null;
    $heroBg = asset('assets/img/home1/home1-banner-img.jpg');
    if ($heroMedia && ($heroMedia['type'] ?? '') === 'image' && ! empty($heroMedia['media'])) {
        $heroBg = asset($heroMedia['media']);
    } elseif (\App\Models\Setting::get('hero_bg')) {
        $heroBg = asset(\App\Models\Setting::get('hero_bg'));
    }
@endphp
<section class="hkc-hero">
    <div class="hkc-hero__media" style="background-image: url('{{ $heroBg }}');"></div>
    <div class="hkc-hero__veil"></div>
    <div class="container">
        <div class="hkc-hero__grid">
            <div class="hkc-hero__copy">
                <p class="hkc-hero__kicker">{{ \App\Support\PageSettings::get('hero_tagline', 'Established Travel Desk') }}</p>
                <h1 class="hkc-hero__title">{{ \App\Support\PageSettings::get('hero_title', 'Explore the World with Expert Guides') }}</h1>
                <p class="hkc-hero__lead">{{ \App\Support\PageSettings::get('hero_subtitle', 'Find perfect travel packages tailored to your dream destination.') }}</p>
                <div class="hkc-hero__ctas">
                    <a href="{{ route('packages') }}" class="hkc-btn hkc-btn--gold">Browse Packages</a>
                    <a href="{{ route('contact') }}" class="hkc-btn hkc-btn--ghost">Speak to Concierge</a>
                </div>
            </div>
            <aside class="hkc-hero__panel">
                <h2 class="hkc-hero__panel-title">Find your tour</h2>
                <form action="{{ route('packages') }}" method="GET" class="hkc-hero__form">
                    <label>
                        <span>Destination / keyword</span>
                        <input type="search" name="keyword" placeholder="e.g. Phuket, temple tour…" value="{{ request('keyword') }}">
                    </label>
                    <div class="hkc-hero__form-row">
                        <a href="{{ route('transfer') }}" class="hkc-hero__quick"><i class="bi bi-bus-front"></i> Transfers</a>
                        <a href="{{ route('activities') }}" class="hkc-hero__quick"><i class="bi bi-compass"></i> Activities</a>
                        <a href="{{ route('hotels') }}" class="hkc-hero__quick"><i class="bi bi-building"></i> Hotels</a>
                    </div>
                    <button type="submit" class="hkc-btn hkc-btn--solid w-100">Search Tours</button>
                </form>
            </aside>
        </div>
    </div>
</section>
