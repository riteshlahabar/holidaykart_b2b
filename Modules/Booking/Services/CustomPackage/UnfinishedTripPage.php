<?php

namespace Modules\Booking\Services\CustomPackage;

use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Vendor\Contracts\UnfinishedWork;

final class UnfinishedTripPage implements UnfinishedWork
{
    public function __construct(private readonly UnfinishedTripRepository $unfinished) {}

    public function pageFor(int $vendorId): ?string
    {
        return $this->unfinished->findActive($vendorId) ? route('packages', ['tab' => 'customize']) : null;
    }
}
