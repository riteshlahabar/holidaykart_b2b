<?php

namespace Modules\Booking\Actions\Panel;

use Illuminate\Support\Arr;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Support\Panel\BookingClosedException;
use Modules\Booking\Support\Panel\PanelBooking;

final class SaveDriverDetails
{
    public function __construct(private readonly AgentBookingRepository $bookings) {}

    /** @param array<string, mixed> $input validated form data */
    public function execute(PanelBooking $booking, array $input): void
    {
        if ($booking->isClosed()) {
            throw BookingClosedException::for($booking);
        }

        $record = $booking->record();
        $details = Arr::only($input, PanelBooking::DRIVER_FIELDS);
        $changed = collect($details)->contains(fn ($value, string $field): bool => $record->getAttribute($field) !== $value);

        // The customer still holds the old driver's details, so they have to be sent again.
        if ($changed) {
            $details['driver_details_sent'] = false;
        }

        $this->bookings->update($booking, $details);
    }
}
