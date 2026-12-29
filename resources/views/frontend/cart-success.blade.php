@extends('layouts.frontend')

@section('title', ($isPaid ? 'Booking Confirmed - ' : 'Booking Saved - ') . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
<div class="cart-success-page py-5 bg-light d-flex align-items-center" style="min-height: 80vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm text-center p-5 rounded-4 border-top border-5 border-success">
                    <div class="card-body">
                        <div class="success-icon mb-4">
                            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                        </div>
                        
                        <h1 class="text-dark mb-3">
                            Booking {{ $isPaid ? 'confirmed' : 'saved' }} for {{ $name }}
                        </h1>
                        <p class="lead text-muted mb-4">
                            {{ $isPaid ? 'The payment is received. Download the PDF and share it with your customer.' : 'Pay to confirm it and get the PDF.' }}
                        </p>

                        <div class="booking-items-list text-start p-4 bg-light rounded-3 mb-4 border text-dark">
                            <h5 class="mb-3 text-dark border-bottom pb-2"><i class="bi bi-card-list me-2"></i>Created Bookings</h5>
                            <ul class="list-unstyled mb-0">
                                @foreach($createdBookings as $b)
                                    <li class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <span class="badge bg-{{ $b['type'] === 'package' ? 'info' : 'primary' }} me-2">
                                                {{ strtoupper($b['type']) }}
                                            </span>
                                            <strong>{{ $b['title'] }}</strong>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="text-muted fw-bold">
                                                Ref: {{ $b['ref'] }}
                                            </div>
                                            @if($isPaid)
                                                @isset($vouchers[$b['ref']])
                                                    <a href="{{ $vouchers[$b['ref']] }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-suitcase-lg me-1"></i>Download Voucher</a>
                                                @endisset
                                                <a href="{{ route($b['type'] === 'transfer' ? 'transfer.pdf' : 'booking.pdf', $b['ref']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>{{ isset($vouchers[$b['ref']]) ? 'Download Invoice' : 'Download PDF' }}</a>
                                            @elseif(\App\Services\RazorpayService::isEnabled() && auth('agent')->check())
                                                @if(($b['type'] ?? '') === 'package')
                                                    <a href="{{ route('agent.pay.booking', $b['ref']) }}" class="btn btn-sm btn-primary">Pay now</a>
                                                @elseif(($b['type'] ?? '') === 'transfer')
                                                    <a href="{{ route('agent.pay.transfer', $b['ref']) }}" class="btn btn-sm btn-primary">Pay now</a>
                                                @endif
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="d-flex justify-content-center gap-3">
                            <a href="{{ route('agent.bookings.index') }}" class="primary-btn1"><span>My Bookings</span><span>My Bookings</span></a>
                            <a href="{{ route('packages') }}" class="primary-btn1 black-bg"><span>Explore More</span><span>Explore More</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
