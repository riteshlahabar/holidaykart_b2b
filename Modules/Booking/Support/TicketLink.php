<?php

namespace Modules\Booking\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Contracts\Routing\UrlGenerator;

/** Expiring links that let the WhatsApp provider and the customer open a ticket PDF without a login. */
final class TicketLink
{
    private const VALID_DAYS = 7;

    public function __construct(private readonly UrlGenerator $url) {}

    public function package(Booking $booking): string
    {
        TicketAccess::assertReady($booking);

        return $this->sign('booking.ticket.shared', $booking->booking_id);
    }

    public function transfer(TransferBooking $booking): string
    {
        TicketAccess::assertReady($booking);

        return $this->sign('transfer.ticket.shared', $booking->booking_ref);
    }

    public function sample(): string
    {
        return $this->sign('sample.ticket.shared');
    }

    private function sign(string $route, ?string $reference = null): string
    {
        return $this->url->temporarySignedRoute($route, now()->addDays(self::VALID_DAYS), array_filter(['reference' => $reference]));
    }
}
