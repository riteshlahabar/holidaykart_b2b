@extends('layouts.frontend')

@section('body_class', 'transfer-page transfer-list-page')
@section('title', 'Transfers - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/transfer.css') }}?v=4.4">
@endsection

@section('content')
@php
    $categoryLabels = [
        'arrival' => 'AIRPORT ARRIVAL',
        'departure' => 'AIRPORT DEPARTURE',
        'intercity' => 'HOTEL TO HOTEL',
    ];
    $routeCount = $routes->count();
@endphp
<div class="transfer-list-page">
    <section class="transfer-list-hero breadcrumb-section four">
        <div class="container">
            <div class="banner-content">
                <h1>Airport &amp; Hotel Transfers</h1>
                <p class="banner-subtitle">Choose a route below. Prices are fixed per vehicle — select a route and complete your booking in minutes.</p>
            </div>
        </div>
    </section>

    <div class="transfer-list-body">
        <div class="container">
            @php $hasKeyword = $keyword !== ''; @endphp

            @if($routes->isEmpty() && !$hasKeyword)
            <div class="transfer-list-intro transfer-list-intro--empty">
                <div class="transfer-list-intro__main">
                    <span class="transfer-list-intro__eyebrow">NO ROUTES AVAILABLE</span>
                    <h2>Popular transfer routes</h2>
                    <p>Private vehicles, professional drivers, and transparent fixed pricing — no surge fees.</p>
                </div>
            </div>
            <div class="text-center py-4">
                <p class="text-muted mb-3">No transfer routes available at the moment.</p>
                <a href="{{ route('transfer.book') }}" class="transfer-route-card__book transfer-route-card__book--inline">
                    Custom transfer request <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            @else
            <div class="transfer-list-intro">
                <div class="transfer-list-intro__main">
                    <span class="transfer-list-intro__eyebrow">{{ $routeCount }} {{ $routeCount === 1 ? 'ROUTE' : 'ROUTES' }} AVAILABLE</span>
                    <h2>Popular transfer routes</h2>
                    <p>Private vehicles, professional drivers, and transparent fixed pricing — no surge fees.</p>
                </div>
                <ul class="transfer-list-intro__trust" aria-label="Service highlights">
                    <li><i class="bi bi-shield-check"></i> Licensed operators</li>
                    <li><i class="bi bi-tag"></i> Fixed per vehicle</li>
                    <li><i class="bi bi-lightning-charge"></i> Instant confirmation</li>
                </ul>
            </div>

            <form action="{{ route('transfer') }}" method="GET" class="transfer-list-search mb-4">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-10 col-md-9">
                        <label class="form-label fw-semibold small text-uppercase text-muted mb-1">Search</label>
                        <input type="text" name="keyword" class="form-control" placeholder="Search transfers by name or route…" value="{{ $keyword }}" style="height:45px;border-radius:10px;">
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <button type="submit" class="btn w-100 text-white fw-semibold" style="background:#F47B20;border:none;height:45px;border-radius:10px;">
                            <i class="bi bi-search me-1"></i> Search
                        </button>
                    </div>
                </div>
                @if($hasKeyword)
                <div class="mt-3">
                    <a href="{{ route('transfer') }}" class="text-danger small text-decoration-none">
                        <i class="bi bi-x-circle me-1"></i>Clear search
                    </a>
                </div>
                @endif
            </form>

            @if($routes->isEmpty())
            <div class="text-center py-5">
                <i class="bi bi-search d-block mb-2 fs-3 text-muted"></i>
                <h5 class="mb-2">No transfers found</h5>
                <p class="text-muted mb-3">Try a different keyword or clear your search.</p>
                <a href="{{ route('transfer') }}" class="transfer-route-card__book transfer-route-card__book--inline">
                    View all transfers <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            @else
            <div class="transfer-route-list">
                @foreach($routes as $route)
                @php
                    $typeLabel = $categoryLabels[$route->category] ?? 'TRANSFER';
                    $pathLabel = ($route->pickup_label && $route->dropoff_label)
                        ? $route->pickup_label . ' → ' . $route->dropoff_label
                        : null;
                    $lowestPrice = $route->lowestVehiclePrice();
                    $lowestDisplay = ($lowestPrice !== null && $lowestPrice > 0)
                        ? \App\Support\PriceMarkup::apply($lowestPrice)
                        : null;
                @endphp
                <article class="transfer-route-card">
                    <a href="{{ route('transfer.book', ['route' => $route->id]) }}" class="transfer-route-card__media" aria-label="Book {{ $route->title }}">
                        <img src="{{ $route->imageUrl() }}" alt="{{ $route->title }}" loading="lazy">
                        <span class="transfer-route-card__media-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                    </a>
                    <div class="transfer-route-card__content">
                        <div class="transfer-route-card__badges">
                            <span class="transfer-route-card__type">{{ $typeLabel }}</span>
                            <span class="transfer-route-card__duration"><i class="bi bi-clock"></i> {{ $route->durationLabel() }}</span>
                        </div>
                        <h2 class="transfer-route-card__title">
                            <a href="{{ route('transfer.book', ['route' => $route->id]) }}">{{ $route->title }}</a>
                        </h2>
                        @if($pathLabel)
                        <p class="transfer-route-card__path"><i class="bi bi-geo-alt"></i> {{ $pathLabel }}</p>
                        @endif
                    </div>
                    <div class="transfer-route-card__pricing">
                        <div class="transfer-route-card__price-wrap">
                            <span class="transfer-route-card__price-label">FROM</span>
                            @if($lowestDisplay)
                                @include('frontend.partials.hk-price', [
                                    'amount' => $lowestDisplay,
                                    'currencyCode' => $route->currencyCode(),
                                    'symbol' => $route->currencySymbol(),
                                    'class' => 'transfer-route-card__price',
                                ])
                            @else
                                <span class="transfer-route-card__price">—</span>
                            @endif
                            <span class="transfer-route-card__price-note">per vehicle</span>
                        </div>
                        <a href="{{ route('transfer.book', ['route' => $route->id]) }}" class="transfer-route-card__book">
                            Book now <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </article>
                @endforeach
            </div>
            @endif
            @endif
        </div>
    </div>
</div>
@endsection
