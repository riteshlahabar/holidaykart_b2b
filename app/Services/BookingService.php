<?php

namespace App\Services;

use App\Models\TravelPackage;
use Modules\Booking\Services\Creation\PackageBookingCreator;
use Modules\Booking\Services\Notifications\PackageBookingNotifier;
use Modules\Booking\Services\Pricing\PackageQuoter;

/** Entry point used by the cloned screens. Pricing, creation and messages live in Modules\Booking\Services. */
class BookingService
{
    public function __construct(
        private readonly PackageQuoter $quoter,
        private readonly PackageBookingCreator $creator,
        private readonly PackageBookingNotifier $notifier,
    ) {}

    public function createBooking(array $data)
    {
        return $this->creator->create($data);
    }

    public function deliverBookingNotifications($booking, $package, int $persons, float $totalAmount, ?array $activityMeta): void
    {
        $this->notifier->send($booking, $package, $persons, $totalAmount, $activityMeta);
    }

    public function quotePackage(TravelPackage $package, array $data): array
    {
        return $this->quoter->quote($package, $data);
    }
}
