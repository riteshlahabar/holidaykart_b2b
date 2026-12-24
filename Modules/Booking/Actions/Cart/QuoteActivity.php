<?php

namespace Modules\Booking\Actions\Cart;

use App\Services\BookingService;
use Modules\Booking\Services\Cart\ActivityItemDescriber;
use Modules\Booking\Services\Cart\CartCatalog;

class QuoteActivity
{
    public function __construct(
        private readonly CartCatalog $catalog,
        private readonly BookingService $bookings,
        private readonly ActivityItemDescriber $describer,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     * @return array<string, mixed>
     */
    public function handle(array $data): array
    {
        $package = $this->catalog->package((int) $data['package_id']);
        $data['activity_service_mode'] = $this->describer->serviceMode($package, $data['activity_service_mode'] ?? null);

        return $this->bookings->quotePackage($package, $data);
    }
}
