<?php

namespace App\Services;

use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Services\InrConverter;

/** Static entry point kept for Blade views. New code injects the Payment module classes. */
class RazorpayService
{
    public static function isEnabled(): bool
    {
        return app(PaymentGateway::class)->isEnabled();
    }

    public static function amountInInr(float $amount, string $fromCurrency = 'INR'): float
    {
        return app(InrConverter::class)->convert($amount, $fromCurrency);
    }
}
