<?php

namespace Modules\Payment\Contracts;

/** Implemented by the Booking module, so Payment can finish a paid cart without knowing how bookings are built. */
interface CreatesCartBookings
{
    /**
     * Runs inside the caller's database transaction.
     *
     * @param  list<array{type: string, title: string, data: array<string, mixed>}>  $lines
     * @param  array{id: int, discount: float}|null  $coupon
     * @param  array<string, mixed>  $payment  payment columns written on every booking
     * @return list<array{type: string, ref: string, title: string}>
     */
    public function create(int $vendorId, array $lines, ?array $coupon, string $customerEmail, array $payment = []): array;
}
