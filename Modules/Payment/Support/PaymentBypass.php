<?php

namespace Modules\Payment\Support;

/** The one rule for skipping the payment: only on a developer's PC, and only when USE_RAZORPAY_PAYMENT is false. */
final class PaymentBypass
{
    public static function isOn(): bool
    {
        return app()->isLocal() && config('services.razorpay.use_payment') === false;
    }
}
