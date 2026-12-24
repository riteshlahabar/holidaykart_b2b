@extends('layouts.frontend')

@section('title', \App\Models\Setting::get('seo_title', 'HolidayKart - Best Travel Packages & Tours'))
@section('meta_description', \App\Models\Setting::get('seo_description', 'Discover curated travel packages, destinations, and hotels with HolidayKart.'))

@section('styles')
@if(\App\Support\PageSettings::sectionEnabled('activities'))
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=9">
@endif
@endsection

@section('content')
    @if(\App\Support\PageSettings::sectionEnabled('banner'))
        @include('frontend.partials.home.banner')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('filter'))
        @include('frontend.partials.home.filter')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('transfers'))
        @include('frontend.partials.home.transfers')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('activities'))
        @include('frontend.partials.home.activities')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('testimonials'))
        @include('frontend.partials.home.testimonials')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('offer_banner'))
        @include('frontend.partials.home.offer-banner')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('faq'))
        @include('frontend.partials.home.faq')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('services'))
        @include('frontend.partials.home.services')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('featured_blocks'))
        @include('frontend.partials.home.featured-blocks')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('offer_packages'))
        @include('frontend.partials.home.offer-packages')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('trip_slider'))
        @include('frontend.partials.home.trip-slider')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('hotels'))
        @include('frontend.partials.home.hotels')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('blog'))
        @include('frontend.partials.home.blog')
    @endif
    @if(\App\Support\PageSettings::sectionEnabled('counters'))
        @include('frontend.partials.home.counters')
    @endif
@endsection
