<?php

namespace Modules\Admin\Repositories;

use App\Models\Tax;
use Illuminate\Database\Eloquent\Collection;

class TaxRepository extends MasterRepository
{
    protected function model(): string
    {
        return Tax::class;
    }

    public function all(): Collection
    {
        return $this->query()->orderBy('name')->get();
    }

    public function withPackageCounts(): Collection
    {
        return $this->query()->withCount('packages')->orderBy('name')->get();
    }
}
