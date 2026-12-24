<?php

namespace Modules\Shared\Support;

use Carbon\CarbonImmutable;

/** The server runs on UTC, so between 00:00 and 05:30 in India its own "today" is still yesterday. */
final class IndianDate
{
    public const TIMEZONE = 'Asia/Kolkata';

    /** Calendar date only: compare it with dates, not with times. */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(now(self::TIMEZONE)->toDateString());
    }

    /** For a stored or submitted calendar date such as 2026-12-25. */
    public static function display(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }
}
