<?php

namespace Modules\Booking\Support\Voucher;

/** Days and nights read from the duration typed in admin, such as "5 Days 4 Nights" or "4N/5D". */
final class TripLength
{
    private function __construct(
        /** 0 when it is not known. */
        public readonly int $days,
        public readonly string $label,
    ) {}

    public static function from(string $duration, int $lastPlannedDay): self
    {
        $days = self::number($duration, 'd(?:ays?)?');
        $nights = self::number($duration, 'n(?:ights?)?');
        $parts = array_filter([
            $days ? $days.($days === 1 ? ' day' : ' days') : '',
            $nights ? $nights.($nights === 1 ? ' night' : ' nights') : '',
        ]);

        return new self(max($days, $lastPlannedDay), $days ? implode(', ', $parts) : $duration);
    }

    private static function number(string $duration, string $unit): int
    {
        return preg_match('/(?<!\d)(\d{1,2})\s*-?\s*'.$unit.'(?![a-z])/i', $duration, $match) ? (int) $match[1] : 0;
    }
}
