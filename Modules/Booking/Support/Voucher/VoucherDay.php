<?php

namespace Modules\Booking\Support\Voucher;

/** One day of the plan. The date is added from the travel date of the booking. */
final class VoucherDay
{
    /** @param list<VoucherItem> $items */
    public function __construct(
        public readonly int $number,
        public readonly string $place,
        public readonly array $items,
    ) {}

    /** @return list<string> */
    public function titles(): array
    {
        return array_values(array_filter(array_map(
            fn (VoucherItem $item): string => $item->title !== '' ? $item->title : VoucherText::line($item->text),
            $this->items,
        )));
    }

    /** Short days stay on one page. A very long text must be free to go on to the next one. */
    public function fitsOnePage(): bool
    {
        return array_sum(array_map(
            fn (VoucherItem $item): int => mb_strlen($item->title.$item->text) + 90 * (substr_count($item->text, "\n") + 2),
            $this->items,
        )) < 2800;
    }

    /**
     * Rows with the same day number become one day, in day order. Days without any text are left out.
     *
     * @param  iterable<self>  $days
     * @return list<self>
     */
    public static function merge(iterable $days): array
    {
        $merged = [];

        foreach ($days as $day) {
            $items = array_values(array_filter($day->items, fn (VoucherItem $item): bool => ! $item->isEmpty()));
            $known = $merged[$day->number] ?? null;

            if ($items !== []) {
                $merged[$day->number] = new self($day->number, $known?->place ?: $day->place, [...($known->items ?? []), ...$items]);
            }
        }
        ksort($merged);

        return array_values($merged);
    }
}
