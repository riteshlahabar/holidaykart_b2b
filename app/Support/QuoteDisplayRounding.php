<?php

namespace App\Support;

/**
 * Round quote line items to 2 decimal places so activity, cart, and checkout
 * show the same exact subtotal, tax, and total (no whole-unit rounding).
 */
class QuoteDisplayRounding
{
    /**
     * @param  array<string, mixed>  $quote
     * @return array<string, mixed>
     */
    public static function apply(array $quote): array
    {
        $subtotal = self::money((float) ($quote['subtotal'] ?? 0));

        $breakdown = [];
        foreach ($quote['tax_breakdown'] ?? [] as $line) {
            if (! is_array($line)) {
                continue;
            }
            $line['amount'] = self::money((float) ($line['amount'] ?? 0));
            $breakdown[] = $line;
        }

        $taxAmount = self::money((float) array_sum(array_column($breakdown, 'amount')));

        $quote['subtotal'] = $subtotal;
        $quote['tax_breakdown'] = $breakdown;
        $quote['tax_amount'] = $taxAmount;
        $quote['total_price'] = self::money($subtotal + $taxAmount);

        foreach (['unit_price', 'vehicle_surcharge', 'adult_unit_price', 'child_unit_price'] as $key) {
            if (array_key_exists($key, $quote) && is_numeric($quote[$key])) {
                $quote[$key] = self::money((float) $quote[$key]);
            }
        }

        return $quote;
    }

    private static function money(float $amount): float
    {
        return round($amount, 2);
    }
}
