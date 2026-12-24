<?php

namespace Modules\Admin\Repositories;

use App\Models\Hotel;
use Illuminate\Database\Eloquent\Collection;

class HotelRepository extends MasterRepository
{
    protected function model(): string
    {
        return Hotel::class;
    }

    public function all(): Collection
    {
        return $this->query()->latest()->get();
    }

    public function publishedOptions(): Collection
    {
        return $this->query()->where('status', 'published')->orderBy('name')->get(['id', 'name', 'location']);
    }
}
