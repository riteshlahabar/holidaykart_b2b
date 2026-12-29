@extends('layouts.frontend')

@section('title', 'Payment Successful - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
<div class="py-5 bg-light d-flex align-items-center" style="min-height: 70vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm text-center p-5 rounded-4 border-top border-5 border-success">
                    <div class="card-body">
                        <i class="bi bi-check-circle-fill text-success mb-3" style="font-size: 4rem;"></i>
                        @php $refundDue = ! empty($session->cart_payload['refund_due']); @endphp
                        <h1 class="h3 mb-3">{{ $refundDue ? 'Payment received, but the booking is cancelled' : 'Booking confirmed for '.$session->customer_name }}</h1>
                        <p class="lead text-muted mb-4">
                            {{ $refundDue
                                ? 'This booking was cancelled before the payment arrived. Our team will contact you about the refund.'
                                : 'The payment is received. Download the PDF and share it with your customer.' }}
                        </p>
                        @if(!empty($session->cart_payload['ref']))
                            <p class="mb-4"><strong>Reference:</strong> {{ $session->cart_payload['ref'] }}</p>
                        @endif
                        @if($session->razorpay_payment_id)
                            <p class="small text-muted mb-4">Transaction ID: {{ $session->razorpay_payment_id }}</p>
                        @endif
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            @foreach($tickets as $ticket)
                                @php $label = ($ticket['voucher'] ? 'Download Invoice ' : 'Download PDF ').$ticket['ref']; @endphp
                                @if($ticket['voucher'])
                                    <a href="{{ $ticket['voucher'] }}" class="primary-btn1"><span>Download Voucher {{ $ticket['ref'] }}</span><span>Download Voucher {{ $ticket['ref'] }}</span></a>
                                @endif
                                <a href="{{ $ticket['url'] }}" target="_blank" rel="noopener" class="primary-btn1"><span>{{ $label }}</span><span>{{ $label }}</span></a>
                            @endforeach
                            <a href="{{ route('agent.bookings.index') }}" class="primary-btn1"><span>My Bookings</span><span>My Bookings</span></a>
                            <a href="{{ route('home') }}" class="primary-btn1 black-bg"><span>Home</span><span>Home</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
