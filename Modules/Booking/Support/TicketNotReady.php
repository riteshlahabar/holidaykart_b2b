<?php

namespace Modules\Booking\Support;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use Modules\Payment\Support\BookingPaymentState;
use RuntimeException;

/** Sends the vendor who asked for the PDF too early back to the booking. */
final class TicketNotReady extends RuntimeException implements ShouldntReport
{
    public function __construct(private readonly Booking|TransferBooking $booking)
    {
        parent::__construct(BookingPaymentState::isCancelled($booking)
            ? 'This booking is cancelled, so it has no PDF.'
            : 'The PDF is ready after payment.');
    }

    public function render(): RedirectResponse
    {
        return redirect()->route('agent.bookings.show', [
            'type' => $this->booking instanceof Booking ? 'package' : 'transfer',
            'id' => $this->booking->getKey(),
        ])->with('error', $this->getMessage());
    }
}
