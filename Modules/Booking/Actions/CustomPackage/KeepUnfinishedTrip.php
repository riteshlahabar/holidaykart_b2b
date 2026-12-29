<?php

namespace Modules\Booking\Actions\CustomPackage;

use Modules\Booking\Models\UnfinishedTrip;
use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Vendor\Models\B2bVendor;

/** Autosave of the Customize package page. Every save starts the 7 days again. */
final class KeepUnfinishedTrip
{
    public function __construct(private readonly UnfinishedTripRepository $unfinished) {}

    /** @param array<string, mixed> $builderState */
    public function handle(B2bVendor $vendor, array $builderState): void
    {
        $this->unfinished->replace($vendor->id, $builderState, now()->addDays(UnfinishedTrip::VALID_DAYS));
    }
}
