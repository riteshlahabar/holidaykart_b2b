<?php

namespace Modules\Booking\Support\Voucher;

/** What the traveller gets, without any amount. Read from the package, or from a custom package booking. */
final class TripPlan
{
    /**
     * @param  list<VoucherDay>  $days
     * @param  list<VoucherItem>  $highlights
     * @param  list<VoucherStay>  $stays
     * @param  list<VoucherItem>  $transfers
     * @param  list<VoucherItem>  $meals
     * @param  list<string>  $included
     * @param  list<string>  $excluded
     */
    public function __construct(
        public readonly string $title,
        public readonly string $places,
        public readonly TripLength $length,
        public readonly ?string $photo,
        public readonly array $days = [],
        public readonly array $highlights = [],
        public readonly array $stays = [],
        public readonly array $transfers = [],
        public readonly array $meals = [],
        public readonly array $included = [],
        public readonly array $excluded = [],
    ) {}
}
