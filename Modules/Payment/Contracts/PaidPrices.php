<?php

namespace Modules\Payment\Contracts;

use Illuminate\Database\Query\Builder;

/** What was really paid in rupees, for modules that show amounts of paid bookings. */
interface PaidPrices
{
    /** Rows of "id" (payment session) and "price_inr" (rupee price before the vendor discount), paid sessions of one vendor only. */
    public function ofVendor(int $vendorId): Builder;
}
