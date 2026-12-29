<?php

namespace Modules\Booking\Services\Voucher;

use App\Models\Booking;
use Modules\Booking\Support\Voucher\Voucher;

/** Collects the content of the tour voucher from the booking and its package. */
final class VoucherBuilder
{
    public function __construct(
        private readonly CataloguePlanReader $catalogue,
        private readonly CustomPlanReader $custom,
        private readonly CoverPhoto $photo,
    ) {}

    public function build(Booking $booking): Voucher
    {
        $plan = empty($booking->activity_meta['is_custom']) ? $this->catalogue->read($booking) : $this->custom->read($booking);

        return Voucher::of($booking, $plan, $this->photo->dataUri($plan->photo));
    }
}
