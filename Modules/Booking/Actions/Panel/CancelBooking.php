<?php

namespace Modules\Booking\Actions\Panel;

use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\PanelBooking;

/** Changes the status only. Payment status stays as it is because refunds are decided elsewhere. */
final class CancelBooking
{
    public function __construct(private readonly AgentBookingRepository $bookings) {}

    public function execute(PanelBooking $booking): void
    {
        if ($booking->isClosed()) {
            throw BookingClosedException::for($booking);
        }

        $this->bookings->update($booking, $booking->cancelledAttributes());
    }
}
