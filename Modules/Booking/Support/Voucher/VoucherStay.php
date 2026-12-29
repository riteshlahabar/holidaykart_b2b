<?php

namespace Modules\Booking\Support\Voucher;

/** A hotel of the package, as typed in admin. */
final class VoucherStay
{
    public function __construct(
        public readonly string $place,
        public readonly string $hotel,
        public readonly string $room,
        public readonly string $meals,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<self>
     */
    public static function fromRows(array $rows): array
    {
        return array_values(array_map(fn (array $row): self => new self(
            VoucherText::line($row['location'] ?? ''),
            VoucherText::line($row['hotel_name'] ?? ''),
            VoucherText::line($row['room_category'] ?? ''),
            VoucherText::line($row['meal_plan'] ?? ''),
        ), $rows));
    }
}
