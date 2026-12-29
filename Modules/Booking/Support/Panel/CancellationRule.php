<?php

namespace Modules\Booking\Support\Panel;

/** The one rule for cancelling: the booking is still open, and travel starts in 24 hours or later. */
final class CancellationRule
{
    private const HOURS_BEFORE_TRAVEL = 24;

    public static function isAllowed(PanelBooking $booking): bool
    {
        return ! $booking->isClosed() && self::isInTime($booking);
    }

    /** @throws BookingClosedException */
    public static function assertAllowed(PanelBooking $booking): void
    {
        if ($booking->isClosed()) {
            throw BookingClosedException::for($booking);
        }

        if (! self::isInTime($booking)) {
            throw BookingClosedException::tooLateToCancel(self::HOURS_BEFORE_TRAVEL);
        }
    }

    private static function isInTime(PanelBooking $booking): bool
    {
        return now()->lessThanOrEqualTo($booking->travelStartsAt()->subHours(self::HOURS_BEFORE_TRAVEL));
    }
}
