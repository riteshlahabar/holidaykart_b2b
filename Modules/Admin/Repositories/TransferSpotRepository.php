<?php

namespace Modules\Admin\Repositories;

use App\Models\TransferSpot;
use Illuminate\Database\Eloquent\Collection;

class TransferSpotRepository extends MasterRepository
{
    protected function model(): string
    {
        return TransferSpot::class;
    }

    public function all(): Collection
    {
        return $this->query()->orderBy('sort_order')->orderBy('name')->get();
    }
}
