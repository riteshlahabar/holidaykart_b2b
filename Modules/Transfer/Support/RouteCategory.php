<?php

namespace Modules\Transfer\Support;

use App\Models\TransferRoute;

/** Decides whether a trip touches an airport, which needs a flight number and air ticket, or only runs between hotels. */
final class RouteCategory
{
    public const INTERCITY = 'intercity';

    private const DEFAULT = 'arrival';

    public static function of(?TransferRoute $route): string
    {
        $category = $route?->category ?: self::DEFAULT;

        // Older hotel-to-hotel routes were saved as arrivals, so the title is checked as well.
        $title = strtolower((string) $route?->title);
        $isHotelToHotel = str_contains($title, 'to') && substr_count($title, 'hotel') >= 2;

        return $isHotelToHotel ? self::INTERCITY : $category;
    }
}
