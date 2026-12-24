<?php

namespace Modules\Shared\Currency;

use Modules\Shared\Currency\Contracts\ExchangeRates;

/** Converts amounts. Only the final amount is rounded, never the rate. */
final class CurrencyConverter
{
    public function __construct(private readonly ExchangeRates $rates) {}

    /** @throws RateUnavailable */
    public function rate(string $from, string $to): float
    {
        return $this->rates->rate($from, $to);
    }

    /**
     * For amounts that are charged or stored.
     *
     * @throws RateUnavailable
     */
    public function convert(float $amount, string $from, string $to): float
    {
        return round($amount * $this->rate($from, $to), 2);
    }

    /** For screens and tickets only: null means the amount must be shown in its own currency. */
    public function rateForDisplay(string $from, string $to): ?float
    {
        try {
            return $this->rate($from, $to);
        } catch (RateUnavailable) {
            return null;
        }
    }
}
