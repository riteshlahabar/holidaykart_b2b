@extends('layouts.frontend')

@section('title', $result->resultHeading() . ' - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/css/hk-activities.css') }}?v=25">
@endsection

@section('content')

    {{-- Page Banner --}}
    <div class="inner-banner-section">
        <div class="container">
            <div class="inner-banner-content">
                <h1>Booking {{ $result->isCancelled() ? 'Cancelled' : ($result->hasPdf() ? 'Confirmed' : 'Saved') }}</h1>
                <ul class="bread-crumb">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li>Booking</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Booking Success Section --}}
    <div class="booking-success-section mb-100 mt-60">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7">
                    <div class="booking-success-card text-center p-5 border rounded shadow-sm">

                        {{-- Success Icon --}}
                        <div class="success-icon mb-4">
                            <div class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:90px; height:90px; background:linear-gradient(135deg, #4CAF50, #2E7D32);">
                                <i class="bi bi-check-lg text-white" style="font-size:40px;"></i>
                            </div>
                        </div>

                        <h2 class="mb-2">{{ $result->resultHeading() }}</h2>
                        <p class="mb-1">Reference: <strong>{{ $result->reference() }}</strong></p>
                        <p class="text-muted mb-4">{{ $result->resultNote() }}</p>

                        {{-- Booking Details --}}
                        <div class="booking-details text-start mb-4">
                            @include('frontend.partials.package-checkout-summary', ['booking' => $booking])
                            <div class="mt-3 px-1 small text-muted">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Customer</span>
                                    <span class="text-dark">{{ $booking->customer_name }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Email</span>
                                    <span class="text-dark">{{ $booking->email }}</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Phone</span>
                                    <span class="text-dark">{{ $booking->phone }}</span>
                                </div>
                            </div>
                        </div>

                        @include('frontend.partials.booking-result-actions')

                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
