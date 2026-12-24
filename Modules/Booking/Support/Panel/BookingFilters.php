<?php

namespace Modules\Booking\Support\Panel;

use Carbon\CarbonImmutable;

/** Validated search options for the vendor's booking list and report. */
final readonly class BookingFilters
{
    public const TIMEZONE = 'Asia/Kolkata';

    public const SORTS = ['reference', 'type', 'customer_name', 'travel_date', 'created_at', 'status', 'payment_status'];

    /** @param  'travel_date'|'created_at'  $dateColumn */
    public function __construct(
        public ?string $type = null,
        public ?string $status = null,
        public ?string $search = null,
        public ?string $from = null,
        public ?string $to = null,
        public string $dateColumn = 'travel_date',
        public string $sort = 'created_at',
        public string $direction = 'desc',
    ) {}

    /** created_at is stored in UTC, so an Indian calendar day has to be shifted before comparing. */
    public function startBoundary(): ?string
    {
        return $this->from === null ? null : $this->boundary($this->from, 0);
    }

    /** First moment after the last selected day. */
    public function endBoundary(): ?string
    {
        return $this->to === null ? null : $this->boundary($this->to, 1);
    }

    private function boundary(string $date, int $addDays): string
    {
        if ($this->dateColumn === 'travel_date') {
            return CarbonImmutable::parse($date)->addDays($addDays)->toDateString();
        }

        return CarbonImmutable::parse($date, self::TIMEZONE)->addDays($addDays)->utc()->toDateTimeString();
    }
}
