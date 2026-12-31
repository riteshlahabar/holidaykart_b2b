<?php

namespace Modules\Payment\Actions;

use App\Models\PaymentSession;
use Modules\Payment\Support\PaymentRejected;
use Modules\Vendor\Models\B2bVendor;

/** Makes the booking Confirmed and Paid without Razorpay. Call it only while PaymentBypass is on. */
class CompleteWithoutPayment
{
    public function __construct(
        private readonly CreatePaymentOrder $order,
        private readonly FulfillPaymentSession $fulfill,
    ) {}

    /** @throws PaymentRejected */
    public function handle(B2bVendor $vendor, string $uuid): PaymentSession
    {
        // Runs every check of a real payment: open session, time limit, cancelled or paid booking, coupon limits.
        $this->order->handle($vendor, $uuid);

        return $this->fulfill->handle($uuid, $vendor->id);
    }
}
