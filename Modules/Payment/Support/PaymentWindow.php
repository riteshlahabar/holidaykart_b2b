<?php

namespace Modules\Payment\Support;

use App\Models\PaymentSession;
use Carbon\CarbonInterface;

/** A payment page keeps its price for a limited time. An order that Razorpay already has can still be paid after it. */
final class PaymentWindow
{
    private const OPEN_MINUTES = 30;

    /** Longer than the page is open, so a payment made in the last minute still finds its coupon reserved. */
    private const COUPON_HOLD_MINUTES = 45;

    public static function isOver(PaymentSession $session): bool
    {
        return $session->created_at->lt(self::openedSince());
    }

    public static function openedSince(): CarbonInterface
    {
        return now()->subMinutes(self::OPEN_MINUTES);
    }

    public static function couponHeldSince(): CarbonInterface
    {
        return now()->subMinutes(self::COUPON_HOLD_MINUTES);
    }

    public static function message(PaymentSession $session): string
    {
        return $session->isForCart()
            ? 'This payment page has expired. Please go back to your cart and check out again.'
            : 'This payment page has expired. Please go to My Bookings and choose Pay now again.';
    }
}
