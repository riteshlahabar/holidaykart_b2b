<?php

namespace Modules\Booking\Services\CustomPackage;

use Modules\Booking\Models\UnfinishedTrip;
use Modules\Shared\Support\IndianDate;

/** Shapes an unfinished trip for the trip builder script. */
final class UnfinishedTripPresenter
{
    /**
     * A travel date that has passed sends the vendor back to the first step to choose a new one.
     *
     * @return array{builder_state: array<string, mixed>, date_expired: bool}
     */
    public function forBuilder(UnfinishedTrip $trip): array
    {
        $state = $trip->builder_state;
        $travelDate = $state['travelDate'] ?? null;
        $dateExpired = $travelDate !== null && $travelDate < IndianDate::today()->toDateString();

        if ($dateExpired) {
            $state = ['step' => 'enquiry', 'travelDate' => null] + $state;
        }

        return ['builder_state' => $state, 'date_expired' => $dateExpired];
    }
}
