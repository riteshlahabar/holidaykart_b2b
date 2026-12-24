<?php

namespace Modules\Admin\Repositories;

use App\Models\Destination;
use Illuminate\Database\Eloquent\Collection;

class DestinationRepository extends MasterRepository
{
    protected function model(): string
    {
        return Destination::class;
    }

    public function all(): Collection
    {
        return $this->query()->latest()->get();
    }

    public function published(): Collection
    {
        return $this->query()->where('status', 'published')->orderBy('name')->get();
    }
}
