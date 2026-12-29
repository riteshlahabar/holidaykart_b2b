<?php

namespace Modules\Booking\Services\Invoice;

use App\Models\Booking;
use App\Models\Setting;
use Modules\Booking\Services\Panel\PanelRupeeRates;
use Modules\Booking\Support\Invoice\Invoice;
use Modules\Booking\Support\Invoice\InvoicePlan;
use Modules\Booking\Support\Invoice\InvoicePrice;
use Modules\Booking\Support\Panel\PackagePanelBooking;

/** Collects what the invoice of a package booking shows, in rupees at the same rate as the vendor panel. */
final class InvoiceBuilder
{
    public function __construct(private readonly PanelRupeeRates $rupees) {}

    public function build(Booking $booking): Invoice
    {
        /** @var PackagePanelBooking $priced */
        $priced = $this->rupees->apply((int) $booking->b2b_vendor_id, collect([new PackagePanelBooking($booking)]))->first();
        $price = InvoicePrice::of($priced, (float) Setting::get('points_value', 1.0));

        return new Invoice($booking, $price, InvoicePlan::of($booking, $price));
    }
}
