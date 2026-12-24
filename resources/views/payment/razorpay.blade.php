@extends('layouts.frontend')

@section('title', 'Pay Online - ' . \App\Models\Setting::get('site_name', 'HolidayKart'))

@section('content')
<div class="py-5 d-flex align-items-center" style="min-height: 70vh; background: linear-gradient(165deg, #f0f5ff 0%, #f7f9fc 45%, #eef8f2 100%);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="bg-white border rounded-4 shadow-sm p-4 p-md-5 text-center">
                    <h1 class="h4 mb-2">Complete your payment</h1>
                    <p class="text-muted mb-4">Please do not refresh this page while payment is in progress.</p>

                    <div class="mb-4 p-3 bg-light rounded-3">
                        @if(($session->cart_payload['discount_percent'] ?? 0) > 0)
                            <div class="d-flex justify-content-between small"><span class="text-muted">Price</span><span>₹{{ number_format((float) $session->cart_payload['price_inr'], 2) }}</span></div>
                            <div class="d-flex justify-content-between small border-bottom pb-2 mb-2"><span class="text-muted">Your discount ({{ (float) $session->cart_payload['discount_percent'] }}%)</span><span>- ₹{{ number_format($session->cart_payload['price_inr'] - (float) $session->amount, 2) }}</span></div>
                        @endif
                        <div class="small text-muted">Amount payable</div>
                        <div class="fs-3 fw-bold text-dark">₹{{ number_format((float) $session->amount, 2) }}</div>
                        @if(!empty($session->cart_payload['title']))
                            <div class="small text-muted mt-1">{{ $session->cart_payload['title'] }}</div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <button type="button" id="rzp-button" class="primary-btn1">
                            <span>Pay with Razorpay</span>
                            <span>Pay with Razorpay</span>
                        </button>
                        <button type="button" id="rzp-cancel" class="btn btn-outline-secondary">Cancel</button>
                    </div>

                    <p id="rzp-error" class="text-danger small mt-3 mb-0 d-none"></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
    "use strict";
    var payBtn = document.getElementById('rzp-button');
    var cancelBtn = document.getElementById('rzp-cancel');
    var errEl = document.getElementById('rzp-error');
    var sessionUuid = @json($session->uuid);
    var businessName = @json($businessName);
    var businessLogo = @json($businessLogo);
    var createOrderUrl = @json(route('payment.razorpay.create-order'));
    var verifyUrl = @json(route('payment.razorpay.verify'));
    var cancelUrl = @json(route('payment.razorpay.cancel'));
    var csrf = @json(csrf_token());

    cancelBtn.addEventListener('click', function () {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = cancelUrl;
        form.innerHTML = '<input type="hidden" name="_token" value="' + csrf + '">' +
            '<input type="hidden" name="payment_session_uuid" value="' + sessionUuid + '">';
        document.body.appendChild(form);
        form.submit();
    });

    function showError(msg) {
        errEl.textContent = msg || 'Unable to start payment.';
        errEl.classList.remove('d-none');
    }

    function openCheckout(orderData) {
        var rzp = new Razorpay({
            key: orderData.key,
            amount: orderData.amount,
            currency: orderData.currency,
            name: businessName,
            description: orderData.description || 'Booking payment',
            image: businessLogo,
            order_id: orderData.order_id,
            prefill: {
                name: orderData.name || '',
                email: orderData.email || '',
                contact: orderData.contact || ''
            },
            theme: { color: '#012f63' },
            handler: function (response) {
                var params = new URLSearchParams({
                    payment_session_uuid: sessionUuid,
                    razorpay_order_id: response.razorpay_order_id,
                    razorpay_payment_id: response.razorpay_payment_id,
                    razorpay_signature: response.razorpay_signature
                });
                window.location.href = verifyUrl + '?' + params.toString();
            }
        });
        rzp.on('payment.failed', function (resp) {
            showError((resp && resp.error && resp.error.description) || 'Payment failed.');
        });
        rzp.open();
    }

    function startPayment() {
        payBtn.disabled = true;
        fetch(createOrderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ payment_session_uuid: sessionUuid })
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
            if (!res.ok || !res.body.status) {
                showError(res.body.message || 'Could not create payment order.');
                payBtn.disabled = false;
                return;
            }
            openCheckout(res.body);
            payBtn.disabled = false;
        })
        .catch(function () {
            showError('Network error while starting payment.');
            payBtn.disabled = false;
        });
    }

    payBtn.addEventListener('click', function (e) {
        e.preventDefault();
        startPayment();
    });

    setTimeout(startPayment, 400);
})();
</script>
@endsection
