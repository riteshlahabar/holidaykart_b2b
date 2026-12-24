<?php

namespace Modules\Payment\Support;

use App\Models\Booking;
use App\Models\TransferBooking;

/** Packages and transfers keep their status in different columns and spellings. */
final class BookingPaymentState
{
    public static function isPaid(Booking|TransferBooking $booking): bool
    {
        return strcasecmp((string) $booking->payment_status, 'paid') === 0;
    }

    public static function isCancelled(Booking|TransferBooking $booking): bool
    {
        return in_array(strtolower((string) self::status($booking)), ['cancelled', 'canceled'], true);
    }

    private static function status(Booking|TransferBooking $booking): ?string
    {
        return $booking instanceof Booking ? $booking->booking_status : $booking->status;
    }
}
