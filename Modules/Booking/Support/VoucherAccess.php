<?php

namespace Modules\Booking\Support;

use App\Models\Booking;

/** The tour voucher follows the ticket rule (paid, not cancelled), for packages only. */
final class VoucherAccess
{
    /** Custom packages are booked on a package record too, so they are included. */
    public static function hasVoucher(Booking $booking): bool
    {
        return $booking->package?->type === 'package';
    }

    public static function isReady(Booking $booking): bool
    {
        return self::hasVoucher($booking) && TicketAccess::isReady($booking);
    }
}
