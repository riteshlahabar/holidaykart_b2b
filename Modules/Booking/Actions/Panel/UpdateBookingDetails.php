<?php

namespace Modules\Booking\Actions\Panel;

use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\PanelBooking;

final class UpdateBookingDetails
{
    public function __construct(private readonly AgentBookingRepository $bookings) {}

    /** @param array<string, mixed> $input validated form data */
    public function execute(PanelBooking $booking, array $input): void
    {
        if ($booking->isClosed()) {
            throw BookingClosedException::for($booking);
        }

        $this->bookings->update($booking, $booking->detailAttributes($input));
    }
}
