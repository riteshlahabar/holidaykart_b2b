<?php

namespace Modules\Admin\Repositories;

use App\Models\TravelPackage;
use Illuminate\Database\Eloquent\Collection;

class TravelPackageRepository extends MasterRepository
{
    protected function model(): string
    {
        return TravelPackage::class;
    }

    public function packages(): Collection
    {
        return $this->query()->with('tradingCountry')->where('type', 'package')->latest()->get();
    }

    public function activities(): Collection
    {
        return $this->query()->with('tradingCountry')->where('type', 'activity')->orderBy('sort_order')->orderBy('title')->get();
    }

    public function byTitle(): Collection
    {
        return $this->query()->with('tradingCountry')->orderBy('title')->get();
    }

    public function publishedOptions(): Collection
    {
        return $this->query()->where('status', 'published')->orderBy('title')->get(['id', 'title', 'location']);
    }

    public function findOfType(int $id, string $type): TravelPackage
    {
        return $this->query()->with('taxes')->where('type', $type)->findOrFail($id);
    }

    /** @param  list<int>  $ids */
    public function assignToSupplier(int $supplierId, array $ids): void
    {
        $this->query()->where('vendor_id', $supplierId)->update(['vendor_id' => null]);
        $this->query()->whereKey($ids)->update(['vendor_id' => $supplierId]);
    }
}
