<?php

namespace Modules\Booking\Support\Voucher;

/** One thing the traveller gets: a day's activity, a sight, a transfer or a meal. */
final class VoucherItem
{
    public function __construct(
        public readonly string $title,
        public readonly string $text = '',
    ) {}

    public function isEmpty(): bool
    {
        return $this->title === '' && $this->text === '';
    }

    /**
     * Rows of package_options, each with a title and a note.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<self>
     */
    public static function fromRows(array $rows): array
    {
        $items = array_map(
            fn (array $row): self => new self(VoucherText::line($row['title'] ?? ''), VoucherText::text($row['description'] ?? '')),
            $rows,
        );

        return array_values(array_filter($items, fn (self $item): bool => ! $item->isEmpty()));
    }
}
