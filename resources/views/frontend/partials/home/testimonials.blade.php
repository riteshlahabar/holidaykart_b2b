@php $testimonials = \App\Support\PageSettings::testimonials(); @endphp
@if(count($testimonials) > 0)
<div class="home1-testimonial-section mb-100">
    <div class="container">
        <div class="row justify-content-center mb-50 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
            <div class="col-xl-6 col-lg-8">
                <div class="section-title text-center">
                    <h2>{{ \App\Support\PageSettings::get('home_testimonials_title', 'Hear It from Travelers') }}</h2>
                    <p>{{ \App\Support\PageSettings::get('home_testimonials_subtitle', 'We create unforgettable travel experiences that match your dreams.') }}</p>
                </div>
            </div>
        </div>
        <div class="row mb-40">
            <div class="col-lg-12">
                <div class="swiper home1-testimonial-slider">
                    <div class="swiper-wrapper">
                        @foreach($testimonials as $index => $item)
                        <div class="swiper-slide">
                            <div class="testimonial-card {{ $index % 2 === 1 ? 'two' : '' }}">
                                <div class="author-area">
                                    <div class="author-img">
                                        @if(!empty($item['image']))
                                        <img src="{{ asset($item['image']) }}" alt="{{ $item['name'] ?? '' }}">
                                        @else
                                        <img src="{{ asset('assets/img/home1/testimonial-author-img' . (($index % 5) + 1) . '.png') }}" alt="{{ $item['name'] ?? '' }}">
                                        @endif
                                    </div>
                                    <div class="author-info">
                                        <h5>{{ $item['name'] ?? 'Traveler' }}</h5>
                                        <span>{{ $item['role'] ?? 'HolidayKart Traveler' }}</span>
                                    </div>
                                </div>
                                <ul class="rating-area">
                                    @for($i = 1; $i <= 5; $i++)
                                    <li><i class="bi bi-circle{{ $i <= ($item['rating'] ?? 5) ? '-fill' : '' }}"></i></li>
                                    @endfor
                                </ul>
                                @if(!empty($item['headline']))<h5>{{ $item['headline'] }}</h5>@endif
                                <div class="content"><p>{{ $item['text'] ?? '' }}</p></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
