<?php

namespace Modules\Admin\Repositories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Collection;

class CouponRepository extends MasterRepository
{
    protected function model(): string
    {
        return Coupon::class;
    }

    public function withUsageCounts(): Collection
    {
        return $this->query()->withCount('usages')->orderByDesc('created_at')->get();
    }
}
