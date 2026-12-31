<?php

namespace Modules\Payment\Support;

/** The one rule for skipping the payment: USE_RAZORPAY_PAYMENT is false. It works in every environment, for every vendor. */
final class PaymentBypass
{
    public static function isOn(): bool
    {
        return config('services.razorpay.use_payment') === false;
    }
}
