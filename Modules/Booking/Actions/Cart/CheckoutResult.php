<?php

namespace Modules\Booking\Actions\Cart;

/** Either a payment to open, or the bookings that were created without payment. */
class CheckoutResult
{
    /** @param  list<array{type: string, ref: string, title: string}>  $createdBookings */
    public function __construct(
        public readonly string $customerName,
        public readonly string $customerEmail,
        public readonly ?string $paymentUuid = null,
        public readonly array $createdBookings = [],
        public readonly bool $isPaid = false,
    ) {}
}
