<?php

namespace Modules\Admin\Repositories;

use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SupplierRepository extends MasterRepository
{
    protected function model(): string
    {
        return Vendor::class;
    }

    public function paginate(int $perPage = 10): LengthAwarePaginator
    {
        return $this->query()->withCount(['vehicles', 'packages'])->paginate($perPage);
    }
}
