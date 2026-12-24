<?php

namespace Modules\Admin\Repositories;

use App\Models\TransferRoute;
use Illuminate\Database\Eloquent\Collection;

class TransferRouteRepository extends MasterRepository
{
    protected function model(): string
    {
        return TransferRoute::class;
    }

    public function all(): Collection
    {
        return $this->query()->with(['pickupSpot', 'dropoffSpot', 'tradingCountry'])->orderBy('sort_order')->orderBy('title')->get();
    }
}
