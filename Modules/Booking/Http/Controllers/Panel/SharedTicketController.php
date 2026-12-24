<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Http\Response;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\TicketAccess;

/** Opened without a login. The "signed" middleware has already checked the link. */
class SharedTicketController extends Controller
{
    public function __construct(private readonly TicketPdf $tickets) {}

    public function package(string $reference): Response
    {
        $booking = Booking::where('booking_id', $reference)->firstOrFail();

        abort_unless(TicketAccess::isReady($booking), 404);

        return $this->tickets->package($booking)->stream($booking->booking_id.'.pdf');
    }

    public function transfer(string $reference): Response
    {
        $booking = TransferBooking::where('booking_ref', $reference)->firstOrFail();

        abort_unless(TicketAccess::isReady($booking), 404);

        return $this->tickets->transfer($booking)->stream($booking->booking_ref.'.pdf');
    }

    public function sample(): Response
    {
        return $this->tickets->sample()->stream('sample-bill.pdf');
    }
}
