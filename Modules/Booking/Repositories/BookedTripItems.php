<?php

namespace Modules\Booking\Repositories;

use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Database\Eloquent\Collection;

/** The activities and vehicles picked in a custom package, also when they are switched off by now. */
final class BookedTripItems
{
    /**
     * @param  list<int>  $ids
     * @return Collection<int, TravelPackage> keyed by id
     */
    public function activities(array $ids): Collection
    {
        return TravelPackage::query()->whereKey($ids)->where('type', 'activity')->get()->keyBy('id');
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> name keyed by id
     */
    public function vehicleNames(array $ids): array
    {
        return TransferVehicle::query()->whereKey($ids)->pluck('name', 'id')->all();
    }
}
