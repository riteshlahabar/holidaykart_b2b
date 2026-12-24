<?php

namespace Modules\Admin\Repositories;

use App\Models\TransferVehicle;
use Illuminate\Database\Eloquent\Collection;

class TransferVehicleRepository extends MasterRepository
{
    protected function model(): string
    {
        return TransferVehicle::class;
    }

    public function all(): Collection
    {
        return $this->query()->orderBy('sort_order')->orderBy('capacity')->get();
    }

    public function byName(): Collection
    {
        return $this->query()->orderBy('name')->get();
    }

    public function active(): Collection
    {
        return $this->query()->active()->get();
    }

    public function activeForActivities(): Collection
    {
        return $this->query()->active()->forActivity()->orderBy('sort_order')->orderBy('name')->get();
    }

    public function renameType(string $oldSlug, string $newSlug): void
    {
        $this->query()->where('vehicle_type', $oldSlug)->update(['vehicle_type' => $newSlug]);
    }

    /** @param  list<int>  $ids */
    public function assignToSupplier(int $supplierId, array $ids): void
    {
        $this->query()->where('vendor_id', $supplierId)->update(['vendor_id' => null]);
        $this->query()->whereKey($ids)->update(['vendor_id' => $supplierId]);
    }
}
