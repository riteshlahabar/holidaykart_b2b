<?php

namespace Modules\Booking\Support\Voucher;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Puts the plan on calendar weeks, Sunday to Saturday, so the whole trip is seen at a glance. */
final class TripCalendar
{
    private const MAX_DAYS = 31;

    /** Longest title of a day with one plan, and with two or more in a short or a long calendar. */
    private const TITLE = 54;

    private const TITLE_OF_TWO = 42;

    private const TITLE_OF_TWO_LONG = 27;

    /**
     * @param  list<VoucherDay>  $days
     * @return list<list<array{date: CarbonImmutable, day: ?int, titles: list<string>, more: int}>> empty when there is no plan to show
     */
    public static function weeks(CarbonImmutable $start, int $length, array $days): array
    {
        if ($days === [] || $length < 1 || $length > self::MAX_DAYS) {
            return [];
        }

        $planned = array_combine(array_column($days, 'number'), array_map(fn (VoucherDay $day): array => $day->titles(), $days));
        $first = $start->subDays($start->dayOfWeek);
        $count = (int) ceil(($start->dayOfWeek + $length) / 7) * 7;
        $cells = [];

        for ($offset = 0; $offset < $count; $offset++) {
            $number = $offset - $start->dayOfWeek + 1;
            $titles = $planned[$number] ?? [];
            $shown = count($titles) > 1 ? 2 : 1;
            $limit = $shown === 1 ? self::TITLE : ($count <= 14 ? self::TITLE_OF_TWO : self::TITLE_OF_TWO_LONG);
            $cells[] = [
                'date' => $first->addDays($offset),
                'day' => $number >= 1 && $number <= $length ? $number : null,
                'titles' => array_map(fn (string $title): string => Str::limit($title, $limit, '…', preserveWords: true), array_slice($titles, 0, $shown)),
                'more' => max(0, count($titles) - $shown),
            ];
        }

        return array_chunk($cells, 7);
    }
}
