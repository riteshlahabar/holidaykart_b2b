<?php

namespace Modules\Vendor\Contracts;

/** Tells the login where a vendor stopped last time. Implemented by the Booking module. */
interface UnfinishedWork
{
    /** Address of the page to continue on, or null when nothing is unfinished. */
    public function pageFor(int $vendorId): ?string;
}
