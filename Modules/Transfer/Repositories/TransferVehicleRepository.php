<?php

namespace Modules\Transfer\Repositories;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Database\Eloquent\Collection;

final class TransferVehicleRepository
{
    /**
     * Active vehicles the route allows; all active vehicles when the route has no limit.
     *
     * @param  list<int>|null  $ids
     * @return Collection<int, TransferVehicle>
     */
    public function availableFor(?TransferRoute $route, ?array $ids = null): Collection
    {
        return TransferVehicle::active()
            ->when($this->allowedIds($route), fn ($query, $allowed) => $query->whereIn('id', $allowed))
            ->when($ids !== null, fn ($query) => $query->whereIn('id', $ids))
            ->get();
    }

    /** @return list<array<string, mixed>> One priced row per vehicle type. */
    public function typeOptions(?TransferRoute $route): array
    {
        return TransferVehicle::transportTypeOptions($this->allowedIds($route), $route?->vehicle_prices);
    }

    /** @return list<int>|null */
    private function allowedIds(?TransferRoute $route): ?array
    {
        $ids = $route?->allowed_vehicle_ids;

        return is_array($ids) && $ids !== [] ? $ids : null;
    }
}
