<?php

namespace Modules\Admin\Repositories;

use App\Models\Inquiry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class InquiryRepository extends MasterRepository
{
    protected function model(): string
    {
        return Inquiry::class;
    }

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->query()->with('b2bVendor')->latest()->paginate($perPage);
    }

    public function recent(int $limit): Collection
    {
        return $this->query()->latest()->limit($limit)->get();
    }
}
