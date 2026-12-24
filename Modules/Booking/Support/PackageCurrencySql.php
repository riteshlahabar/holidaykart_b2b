<?php

namespace Modules\Booking\Support;

use Modules\Booking\Services\CustomPackage\TripCatalog;

/** SQL twin of CurrencyFormatter::codeForBooking(), for totals that are added up in the database. */
final class PackageCurrencySql
{
    /** Aliases are fixed names from our own queries, never request values. */
    public static function expression(string $bookings, string $packages, string $countries): string
    {
        $slug = TripCatalog::PLACEHOLDER_SLUG;
        $custom = "NULLIF(REPLACE(JSON_EXTRACT({$bookings}.activity_meta, '$.currency_code'), '\"', ''), 'null')";

        return "COALESCE(CASE WHEN {$packages}.slug = '{$slug}' THEN {$custom} END, {$countries}.currency_code, 'INR')";
    }
}
