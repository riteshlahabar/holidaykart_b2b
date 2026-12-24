<?php

namespace Modules\Booking\Support;

/** SQL twin of InrConverter::savedRate(), for totals that are added up in the database. Null when no usable rate was saved. */
final class InrRateSql
{
    /** Aliases and expressions are fixed text from our own queries, never request values. */
    public static function savedOnPackage(string $bookings, string $currency): string
    {
        $rate = "CAST(NULLIF(REPLACE(JSON_EXTRACT({$bookings}.activity_meta, '$.exchange_rate'), '\"', ''), 'null') AS DECIMAL(24,12))";

        // A saved 1 between two currencies comes from an old outage and is no real rate.
        return "CASE WHEN UPPER({$currency}) = 'INR' THEN 1 WHEN UPPER({$bookings}.display_currency_code) = 'INR' AND {$rate} > 0 AND {$rate} <> 1 THEN {$rate} END";
    }

    public static function savedOnTransfer(string $bookings, string $currency): string
    {
        $rate = "{$bookings}.exchange_rate";

        return "CASE WHEN UPPER({$currency}) = 'INR' THEN 1 WHEN UPPER({$bookings}.display_currency_code) = 'INR' AND {$rate} > 0 THEN {$rate} END";
    }

    /** Whole paise per booking, like round() in PHP: the tiny addition keeps an exact half paisa from being rounded down. */
    public static function rupees(string $amount, string $rate): string
    {
        return "ROUND({$amount} * {$rate} + 0.00000001, 2)";
    }
}
