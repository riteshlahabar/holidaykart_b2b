@extends('layouts.frontend')

@section('title', ($pageTitle ?? 'Travel Packages') . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Browse our curated ' . strtolower($pageTitle ?? 'packages') . '. Filter by destination, duration, and price to find your perfect holiday.')

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=9">
@endsection

@section('body_class')
hk-act-page
@endsection

@section('content')
@php
    $isActivities = request('tab') === 'activities' || ($pageTitle ?? '') === 'Activities';
    $listingLabel = strtolower($pageTitle ?? 'packages');
@endphp

    <section class="hk-act-hero">
        <div class="container">
            <ul class="hk-breadcrumb">
                <li><a href="{{ route('home') }}">Home</a></li>
                <li>{{ $pageTitle ?? 'Packages' }}</li>
            </ul>
            <h1>{{ $pageTitle ?? 'Travel Packages' }}</h1>
            @if($isActivities)
                <p class="hk-act-hero__lead">
                    Handpicked tours and experiences with transparent pricing — book shared (SIC) or private (PVT) with optional spot add-ons.
                </p>
                <div class="hk-act-legend">
                    <span class="hk-act-legend__item"><span class="hk-act-legend__dot hk-act-legend__dot--sic"></span> SIC — Shared coach</span>
                    <span class="hk-act-legend__item"><span class="hk-act-legend__dot hk-act-legend__dot--pvt"></span> PVT — Private tour</span>
                </div>
            @else
                <p class="hk-act-hero__lead">
                    Handpicked holiday packages with transparent pricing in your destination currency.
                </p>
            @endif
        </div>
    </section>

    <div class="package-listing-section mb-100" style="background: var(--hk-sand, #f6f3ee); padding-bottom: 4rem;">
        <div class="container">

            @if(!$isActivities)
            <div class="card p-4 mb-4 text-white border-0" style="background: linear-gradient(135deg, #012f63, #071525); border-radius: 16px; margin-top: -30px;">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h3 class="fw-bold mb-1 text-white"><i class="bi bi-magic me-2"></i>Customize Your Own Holiday</h3>
                        <p class="mb-0 opacity-90">Can't find the perfect package? Choose your own days, activities, meals, and transfers to design a bespoke holiday package.</p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="{{ route('packages', ['tab' => 'customize']) }}" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-primary">
                            Build Custom Package <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endif

            <form action="{{ route('activities') }}" method="GET" class="hk-filter-card">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-10 col-md-9">
                        <label class="form-label">Search</label>
                        <input type="text" name="keyword" class="form-control" placeholder="Search activities by name or location…" value="{{ request('keyword') }}">
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <button type="submit" class="hk-btn-filter">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </div>
                @if(request()->filled('keyword'))
                <div class="mt-3 pt-2 border-top">
                    <a href="{{ route('activities') }}" class="text-danger small text-decoration-none">
                        <i class="bi bi-x-circle me-1"></i>Clear search
                    </a>
                </div>
                @endif
            </form>

            <div class="hk-results-bar">
                <p>Showing <strong>{{ $packages->firstItem() ?? 0 }}–{{ $packages->lastItem() ?? 0 }}</strong> of <strong>{{ $packages->total() }}</strong> {{ $listingLabel }}</p>
            </div>

            <div class="row gy-4">
                @forelse($packages as $package)
                    @if(($package->type ?? '') === 'activity')
                        @include('frontend.partials.activity-card', ['package' => $package])
                    @else
                        @include('frontend.partials.package-card', ['package' => $package, 'colClass' => 'col-lg-4 col-md-6'])
                    @endif
                @empty
                <div class="col-12">
                    <div class="hk-empty-state">
                        <i class="bi bi-compass d-block"></i>
                        <h5 class="mb-2">No {{ $listingLabel }} found</h5>
                        <p class="text-muted mb-3">Try different keywords or clear your filters.</p>
                        <a href="{{ route('activities') }}" class="hk-btn-book">
                            View all {{ $pageTitle ?? 'packages' }}
                        </a>
                    </div>
                </div>
                @endforelse
            </div>

            @if($packages->hasPages())
            <div class="d-flex justify-content-center mt-5">
                {{ $packages->withQueryString()->links() }}
            </div>
            @endif
        </div>
    </div>

@endsection
