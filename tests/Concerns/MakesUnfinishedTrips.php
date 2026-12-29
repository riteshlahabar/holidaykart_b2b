<?php

namespace Tests\Concerns;

use Modules\Booking\Models\UnfinishedTrip;
use Modules\Vendor\Models\B2bVendor;

trait MakesUnfinishedTrips
{
    protected function page(): string
    {
        return route('packages', ['tab' => 'customize']);
    }

    protected function unfinishedTrip(B2bVendor $vendor, ?array $state = null): UnfinishedTrip
    {
        return UnfinishedTrip::create([
            'b2b_vendor_id' => $vendor->id,
            'builder_state' => $state ?? $this->planState(),
            'expires_at' => now()->addDays(7),
        ]);
    }

    protected function planState(array $overrides = []): array
    {
        return $overrides + [
            'step' => 'plan',
            'contactName' => 'Asha',
            'contactEmail' => 'asha@example.test',
            'contactPhone' => '9876543210',
            'travelDate' => now()->addDays(20)->toDateString(),
            'cities' => [['city' => 'Krabi', 'transfer_city' => 'Krabi', 'nights' => 1]],
            'days' => 2,
            'dayItems' => [
                1 => [],
                2 => [['uid' => 't_1_ab', 'type' => 'transfer', 'transfer_route_id' => 7, 'vehicle_type' => 'sedan', 'vehicle_qty' => 1]],
            ],
        ];
    }
}
