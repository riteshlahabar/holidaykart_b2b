@extends('layouts.frontend')

@section('title', 'Packages - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))
@section('meta_description', 'Choose a ready-made holiday package or customize your own day-wise itinerary with live pricing.')

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=9">
<link rel="stylesheet" href="{{ asset('assets/css/hk-custom-package.css') }}?v=16">
@endsection

@section('body_class')
hk-act-page
@endsection

@section('content')
@php
    $tab = $tab ?? 'ready';
@endphp

<section class="hk-act-hero">
    <div class="container">
        <ul class="hk-breadcrumb">
            <li><a href="{{ route('home') }}">Home</a></li>
            <li>Packages</li>
        </ul>
        <h1>Packages</h1>
        <p class="hk-act-hero__lead">
            Book a ready-made package as-is, or build a custom day-wise trip — save it, book now, or send an inquiry.
        </p>
    </div>
</section>

<div class="hk-pkg-hub">
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        <div class="hk-pkg-tabs" role="tablist">
            <a href="{{ route('packages', ['tab' => 'ready']) }}"
               class="hk-pkg-tabs__btn {{ $tab === 'ready' ? 'is-active' : '' }}"
               role="tab"
               aria-selected="{{ $tab === 'ready' ? 'true' : 'false' }}">
                <i class="bi bi-journal-bookmark"></i>
                <span>
                    <strong>Ready Packages</strong>
                    <small>Book curated packages &amp; activities as-is</small>
                </span>
            </a>
            <a href="{{ route('packages', ['tab' => 'customize']) }}"
               class="hk-pkg-tabs__btn {{ $tab === 'customize' ? 'is-active' : '' }}"
               role="tab"
               aria-selected="{{ $tab === 'customize' ? 'true' : 'false' }}">
                <i class="bi bi-sliders"></i>
                <span>
                    <strong>Customize Package</strong>
                    <small>Save, book, or enquire day-wise</small>
                </span>
            </a>
        </div>

        @if($tab === 'ready')
            @include('frontend.partials.packages.ready-listing', ['packages' => $packages])
        @else
            @include('frontend.partials.packages.customize-builder', ['builderData' => $builderData])
        @endif
    </div>
</div>
@endsection

@section('scripts')
@if(($tab ?? '') === 'customize')
<script>
window.HK_CUSTOM_PACKAGE = @json($builderData);
</script>
<script src="{{ asset('assets/js/hk-custom-package.js') }}?v=25"></script>
@endif
@endsection
