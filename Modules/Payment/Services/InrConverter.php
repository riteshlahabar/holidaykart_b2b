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

    /**
     * A booking shown to its customer in INR is charged at the rate on its ticket, all others at the current rate.
     *
     * @throws RateUnavailable
     */
    public function forBooking(Booking|TransferBooking $booking, float $amount, string $fromCurrency): float
    {
        $rate = strtoupper((string) $booking->display_currency_code) === 'INR' ? CurrencyFormatter::storedRate($booking) : null;

        return $rate ? round($amount * $rate, 2) : $this->convert($amount, $fromCurrency);
    }

    /** @throws RateUnavailable */
    public function convert(float $amount, string $fromCurrency): float
    {
        return $this->currency->convert($amount, trim($fromCurrency) ?: 'INR', 'INR');
    }
}
