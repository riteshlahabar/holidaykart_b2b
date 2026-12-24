@extends('layouts.frontend')

@section('title', 'Destinations - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Explore top travel destinations worldwide. Find your perfect holiday location with HolidayKart.')

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Travel Destinations</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Destinations</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Destinations Listing --}}
    <div class="destinations-section mb-100 mt-60">
        <div class="container">
            <div class="row gy-4">
                @forelse($destinations as $dest)
                <div class="col-lg-4 col-md-6 wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                    <div class="destination-card-v2">
                        <a href="{{ route('destinations.details', $dest->slug) }}" class="destination-img">
                            @if($dest->featured_image)
                                <img src="{{ asset($dest->featured_image) }}" alt="{{ $dest->name }}" style="width:100%; height:260px; object-fit:cover; border-radius:12px 12px 0 0;">
                            @else
                                <img src="{{ asset('assets/img/home1/destination-img1.jpg') }}" alt="{{ $dest->name }}" style="width:100%; height:260px; object-fit:cover; border-radius:12px 12px 0 0;">
                            @endif
                        </a>
                        <div class="destination-content p-4 border border-top-0 rounded-bottom">
                            <a href="{{ route('destinations.details', $dest->slug) }}" class="title-area d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-geo-alt-fill text-primary"></i>
                                <h5 class="mb-0">{{ $dest->name }}, {{ $dest->country }}</h5>
                            </a>
                            @if($dest->description)
                            <p class="text-muted small mb-3">{{ Str::limit(strip_tags($dest->description), 100) }}</p>
                            @endif
                            <a href="{{ route('destinations.details', $dest->slug) }}" class="primary-btn1">
                                <span>Explore <i class="bi bi-arrow-right ms-2"></i></span>
                                <span>Explore <i class="bi bi-arrow-right ms-2"></i></span>
                            </a>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-5">
                    <i class="bi bi-map fs-1 text-muted d-block mb-3"></i>
                    <h5>No destinations available yet</h5>
                    <p class="text-muted">We're adding amazing destinations soon. Check back later!</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

@endsection
