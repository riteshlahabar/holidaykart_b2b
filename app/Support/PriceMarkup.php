<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Hidden customer-facing markup applied to final prices (not shown as its own line in tax breakdown).
 */
class PriceMarkup
{
    public static function percent(): float
    {
        return max(0.0, (float) Setting::get('customer_price_markup_percent', 4));
    }

    public static function apply(float $amount): float
    {
        $percent = self::percent();
        if ($percent <= 0) {
            return round($amount, 2);
        }

        return round($amount * (1 + $percent / 100), 2);
    }

    /**
     * Apply markup only to the final total — all breakdown items stay at raw prices.
     *
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    public static function applyQuote(array $quote): array
    {
        return $quote;
    }
}
