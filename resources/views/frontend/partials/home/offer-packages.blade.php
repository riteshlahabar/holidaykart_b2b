@if(isset($recentPackages) && $recentPackages->count() > 0)
<div class="home1-offer-package-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_offer_packages_title', 'Last Minute Deals!') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_offer_packages_subtitle', 'Limited-time packages at special prices.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-md-5 gy-4">
            @foreach($recentPackages->take(3) as $package)
                @include('frontend.partials.package-card', [
                    'package' => $package,
                    'colClass' => 'col-lg-4 col-md-6',
                    'compact' => true,
                ])
            @endforeach
        </div>
    </div>
</div>
@endif
