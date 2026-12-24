@extends('layouts.frontend')

@section('title', 'Hotels - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Browse our curated hotels worldwide. Find comfortable and premium stays for your travel needs.')

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Hotels & Stays</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Hotels</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Hotels Listing --}}
    <div class="hotels-section mb-100 mt-60">
        <div class="container">
            <div class="row gy-4">
                @forelse($hotels as $hotel)
                <div class="col-lg-4 col-md-6 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                    <div class="hotel-card border rounded overflow-hidden">
                        <div class="hotel-img">
                            <a href="{{ route('hotels.details', $hotel->slug) }}">
                                @if($hotel->featured_image)
                                    <img src="{{ asset($hotel->featured_image) }}" alt="{{ $hotel->name }}" style="width:100%; height:240px; object-fit:cover;">
                                @else
                                    <img src="{{ asset('assets/img/home1/hotel-img1.jpg') }}" alt="{{ $hotel->name }}" style="width:100%; height:240px; object-fit:cover;">
                                @endif
                            </a>
                        </div>
                        <div class="hotel-content p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="mb-0"><a href="{{ route('hotels.details', $hotel->slug) }}" class="text-decoration-none text-dark">{{ $hotel->name }}</a></h5>
                                @if($hotel->rating)
                                <div class="star-rating">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="bi bi-star{{ $i <= $hotel->rating ? '-fill text-warning' : ' text-muted' }}"></i>
                                    @endfor
                                </div>
                                @endif
                            </div>
                            <p class="text-muted small mb-2">
                                <i class="bi bi-geo-alt me-1"></i>{{ $hotel->location }}
                            </p>
                            @if($hotel->description)
                            <p class="text-muted small mb-3">{{ Str::limit(strip_tags($hotel->description), 100) }}</p>
                            @endif
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="hotel-price">
                                    @if($hotel->price)
                                    <small class="text-muted">From</small>
                                    <strong class="text-primary">₹{{ number_format($hotel->price) }}<small class="text-muted fw-normal">/night</small></strong>
                                    @endif
                                </div>
                                <a href="{{ route('hotels.details', $hotel->slug) }}" class="primary-btn1">
                                    <span>View Hotel</span><span>View Hotel</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-5">
                    <i class="bi bi-building fs-1 text-muted d-block mb-3"></i>
                    <h5>No hotels available yet</h5>
                    <p class="text-muted">We're adding properties soon. Check back later!</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

@endsection
