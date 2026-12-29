<?php

namespace Modules\Booking\Support\Panel;

use DomainException;

/** The message is shown to the vendor. */
final class BookingClosedException extends DomainException
{
    public static function for(PanelBooking $booking): self
    {
        $status = strtolower(BookingStatusLabel::label($booking->rawStatus()));

        return new self("This booking is already {$status}, so it cannot be changed.");
    }

    public static function tooLateToCancel(int $hours): self
    {
        return new self("This booking cannot be cancelled now. Cancelling is possible only until {$hours} hours before travel.");
    }
}
