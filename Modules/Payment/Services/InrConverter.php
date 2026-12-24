<?php

namespace Modules\Payment\Services;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use Modules\Shared\Currency\CurrencyConverter;
use Modules\Shared\Currency\RateUnavailable;

/** Razorpay charges INR, while bookings are priced in the currency of their country. */
class InrConverter
{
    public function __construct(private readonly CurrencyConverter $currency) {}

    /** @throws RateUnavailable */
    public function forBooking(Booking|TransferBooking $booking, float $amount, string $fromCurrency): float
    {
        return round($amount * $this->rateForBooking($booking, $fromCurrency), 2);
    }

    /**
     * A booking shown to its customer in INR is charged at the rate on its ticket, all others at the current rate.
     *
     * @throws RateUnavailable
     */
    public function rateForBooking(Booking|TransferBooking $booking, string $fromCurrency): float
    {
        return $this->savedRate($booking) ?? $this->currency->rate(trim($fromCurrency) ?: 'INR', 'INR');
    }

    /** The saved rate leads to the currency the customer saw, so it is a rupee rate only when that was INR. */
    public function savedRate(Booking|TransferBooking $booking): ?float
    {
        return strtoupper((string) $booking->display_currency_code) === 'INR' ? CurrencyFormatter::storedRate($booking) : null;
    }

    /** @throws RateUnavailable */
    public function convert(float $amount, string $fromCurrency): float
    {
        return $this->currency->convert($amount, trim($fromCurrency) ?: 'INR', 'INR');
    }
}
