<?php

namespace Modules\Catalog\Contracts;

/** Supplies the data of the day-wise "Customize Package" screen. Implemented by the Booking module. */
interface TripBuilder
{
    /** @return array<string, mixed> */
    public function payload(int $vendorId, int $draftId = 0): array;
}
