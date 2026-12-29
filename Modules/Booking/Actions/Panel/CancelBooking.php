<?php

namespace Modules\Booking\Actions\Panel;

use Illuminate\Support\Facades\DB;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\CancellationRule;
use Modules\Booking\Support\Panel\PanelBooking;

/** Changes the status only. Payment status and amounts stay as they are because refunds are given by hand. */
final class CancelBooking
{
    public function __construct(private readonly AgentBookingRepository $bookings) {}

    /** @throws BookingClosedException */
    public function execute(PanelBooking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            // Checked on the locked row: a payment for this booking may be arriving at the same moment.
            $current = $this->bookings->lock($booking);
            CancellationRule::assertAllowed($current);

            $this->bookings->update($current, $current->cancelledAttributes());
        });
    }
}
