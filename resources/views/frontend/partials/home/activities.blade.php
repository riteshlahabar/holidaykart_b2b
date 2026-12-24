@if(isset($homeActivities) && $homeActivities->isNotEmpty())
<div class="home1-travel-package-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_activities_title', 'Popular Activities') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_activities_subtitle', 'Handpicked tours and experiences across Thailand — from island cruises to jungle adventures.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-lg-5 gy-4">
            @foreach($homeActivities as $package)
                @include('frontend.partials.activity-card', ['package' => $package, 'colClass' => 'col-lg-4 col-md-6'])
            @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('activities') }}" class="primary-btn1">
                <span>View All Activities <i class="bi bi-arrow-right ms-2"></i></span>
                <span>View All Activities <i class="bi bi-arrow-right ms-2"></i></span>
            </a>
        </div>
    </div>
</div>
@endisset
