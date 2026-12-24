<?php

namespace Modules\Booking\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use Modules\Payment\Support\BookingPaymentState;

/** The one rule for the ticket PDF: it exists once the booking is paid, and not when the booking is cancelled. */
final class TicketAccess
{
    public static function isReady(Booking|TransferBooking $booking): bool
    {
        return BookingPaymentState::isPaid($booking) && ! BookingPaymentState::isCancelled($booking);
    }

    /** @throws TicketNotReady */
    public static function assertReady(Booking|TransferBooking $booking): void
    {
        if (! self::isReady($booking)) {
            throw new TicketNotReady($booking);
        }
    }
}
