<?php

namespace Modules\Booking\Services\Panel;

use Illuminate\Support\Collection;
use Modules\Booking\Repositories\PaidInrRates;
use Modules\Booking\Support\Panel\PanelBooking;
use Modules\Payment\Services\InrConverter;
use Modules\Shared\Currency\RateUnavailable;

/**
 * Gives bookings the rate at which the vendor panel shows them in rupees:
 * the rate saved on the booking, else the rate of its payment, else today's rate, as "Pay now" does.
 */
final class PanelRupeeRates
{
    public function __construct(
        private readonly InrConverter $inr,
        private readonly PaidInrRates $paid,
    ) {}

    /**
     * @param  Collection<int, PanelBooking>  $bookings  of this vendor
     * @return Collection<int, PanelBooking>
     */
    public function apply(int $vendorId, Collection $bookings): Collection
    {
        $sessions = $bookings->map(fn (PanelBooking $booking) => $booking->paidSessionId())->filter()->unique()->values()->all();
        $paidRates = $this->paid->forSessions($vendorId, $sessions);

        return $bookings->map(fn (PanelBooking $booking) => $booking->withInrRate($this->rate($booking, $paidRates)));
    }

    /** @param  array<int, float>  $paidRates  payment session => rate of its bookings that are not in rupees */
    private function rate(PanelBooking $booking, array $paidRates): ?float
    {
        if ($booking->currencyCode() === 'INR') {
            return 1.0;
        }

        return $this->inr->savedRate($booking->record()) ?? $paidRates[$booking->paidSessionId()] ?? $this->today($booking);
    }

    /** Null when no rate is known: the panel then shows the booking's own currency. */
    private function today(PanelBooking $booking): ?float
    {
        try {
            return $this->inr->rateForBooking($booking->record(), $booking->currencyCode());
        } catch (RateUnavailable) {
            return null;
        }
    }
}
