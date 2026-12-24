<?php

namespace Modules\Admin\Repositories;

use App\Models\TransferVehicleType;
use Illuminate\Database\Eloquent\Collection;

class TransferVehicleTypeRepository extends MasterRepository
{
    protected function model(): string
    {
        return TransferVehicleType::class;
    }

    public function all(): Collection
    {
        return $this->query()->orderBy('sort_order')->orderBy('label')->get();
    }
}
