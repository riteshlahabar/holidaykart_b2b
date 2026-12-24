<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Modules\Shared\Support\IndianDate;

class TransferBookingRules
{
    /** Today and tomorrow are blocked when restriction is on; earliest bookable day is today + 2. */
    public const ADVANCE_DAYS = 2;

    public static function advanceRestrictionEnabled(): bool
    {
        return filter_var(
            Setting::get('transfer_advance_booking_restriction', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public static function minTravelDate(): CarbonImmutable
    {
        if (! self::advanceRestrictionEnabled()) {
            return IndianDate::today();
        }

        return IndianDate::today()->addDays(self::ADVANCE_DAYS);
    }

    public static function minTravelDateString(): string
    {
        return self::minTravelDate()->toDateString();
    }

    public static function isAllowedDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }

        try {
            $selected = CarbonImmutable::parse($date)->startOfDay();
        } catch (\Exception $e) {
            return false;
        }

        return $selected->greaterThanOrEqualTo(self::minTravelDate());
    }

    public static function isClosedDate(?string $date): bool
    {
        if ($date === null || $date === '') {
            return false;
        }

        try {
            $selected = CarbonImmutable::parse($date)->startOfDay();
        } catch (\Exception $e) {
            return false;
        }

        if (! self::advanceRestrictionEnabled()) {
            return $selected->lessThan(IndianDate::today());
        }

        return $selected->lessThanOrEqualTo(IndianDate::today()->addDay());
    }

    public static function dateClosedMessage(): string
    {
        return 'Booking closed for today.';
    }

    public static function validationMessage(): string
    {
        if (! self::advanceRestrictionEnabled()) {
            return 'Please select today or a future travel date.';
        }

        return self::dateClosedMessage().' Please select a date from '
            .self::minTravelDate()->format('d/m/Y').' onwards.';
    }
}
