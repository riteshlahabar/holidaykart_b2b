@if(isset($featuredSections) && $featuredSections->isNotEmpty())
    @foreach($featuredSections as $section)
    @php
        $itemCount = $section['items']->count();
        $colClass = $itemCount <= 3 ? 'col-lg-4 col-md-6' : 'col-xl-3 col-lg-3 col-md-6';
    @endphp
    <div class="home1-travel-package-section mb-100">
        <div class="container">
            <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                <div class="col-xl-6 col-lg-8">
                    <div class="section-title text-center">
                        <h2>{{ $section['title'] }}</h2>
                        @if(!empty($section['subtitle']))
                        <p>{{ $section['subtitle'] }}</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="row gy-lg-5 gy-4 package-grid">
                @if($section['type'] === 'hotel')
                    @foreach($section['items'] as $hotel)
                        @include('frontend.partials.hotel-card', [
                            'hotel' => $hotel,
                            'colClass' => $colClass,
                            'showHotBadge' => $section['show_hot_badge'],
                        ])
                    @endforeach
                @else
                    @foreach($section['items'] as $package)
                        @include('frontend.partials.package-card', [
                            'package' => $package,
                            'colClass' => $colClass,
                            'compact' => true,
                            'showHotBadge' => $section['show_hot_badge'] || $package->featured,
                        ])
                    @endforeach
                @endif
            </div>
            <div class="text-center mt-5">
                <a href="{{ $section['cta_link'] }}" class="primary-btn1">
                    <span>{{ $section['cta_text'] }} <i class="bi bi-arrow-right ms-2"></i></span>
                    <span>{{ $section['cta_text'] }} <i class="bi bi-arrow-right ms-2"></i></span>
                </a>
            </div>
        </div>
    </div>
    @endforeach
@endif
