@if(isset($homeTransferRoutes) && $homeTransferRoutes->isNotEmpty())
<div class="home1-travel-package-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_transfers_title', 'Popular Transfers') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_transfers_subtitle', 'Private airport and hotel transfers with fixed per-vehicle pricing and professional drivers.') }}</p>
                </div>
            </div>
        </div>
        <div class="row gy-lg-5 gy-4">
            @foreach($homeTransferRoutes as $route)
                @include('frontend.partials.transfer-route-card', ['route' => $route])
            @endforeach
        </div>
        <div class="text-center mt-5">
            <a href="{{ route('transfer') }}" class="primary-btn1">
                <span>View All Transfers <i class="bi bi-arrow-right ms-2"></i></span>
                <span>View All Transfers <i class="bi bi-arrow-right ms-2"></i></span>
            </a>
        </div>
    </div>
</div>
@endisset
