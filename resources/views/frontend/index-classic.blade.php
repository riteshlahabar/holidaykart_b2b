@extends('layouts.frontend')

@section('title', \App\Models\Setting::get('seo_title', 'HolidayKart - Best Travel Packages & Tours'))
@section('meta_description', \App\Models\Setting::get('seo_description', 'Discover curated travel packages, destinations, and hotels with HolidayKart.'))

@section('body_class', 'hkc-home')

@section('styles')
@if(\App\Support\PageSettings::sectionEnabled('activities'))
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=9">
@endif
@endsection

@section('content')
    {{-- Classic home: editorial order — hero desk → destinations → packages → services → hotels → counters → testimonials → blog → faq --}}
    @include('frontend.partials.classic.home.hero')

    @include('frontend.partials.classic.home.destinations')

    @include('frontend.partials.classic.home.packages')

    @if(\App\Support\PageSettings::sectionEnabled('services'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.services')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('transfers') && isset($homeTransferRoutes) && $homeTransferRoutes->count())
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.transfers')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('activities'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.activities')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('hotels'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.hotels')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('counters'))
        <div class="hkc-section hkc-wrap-modern hkc-counters">
            @include('frontend.partials.home.counters')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('testimonials'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.testimonials')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('blog'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.blog')
        </div>
    @endif

    @if(\App\Support\PageSettings::sectionEnabled('faq'))
        <div class="hkc-section hkc-wrap-modern">
            @include('frontend.partials.home.faq')
        </div>
    @endif
@endsection
