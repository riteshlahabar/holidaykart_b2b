<?php

namespace Modules\Pricing\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Pricing\Models\PackagePricePeriod;
use Modules\Pricing\Support\PeriodListFilter;

final class PackagePricePeriodRepository
{
    private const PER_PAGE = 15;

    public function paginate(PeriodListFilter $filter): LengthAwarePaginator
    {
        return PackagePricePeriod::query()
            ->when($filter->search !== '', fn (Builder $query) => $this->search($query, $filter))
            ->orderBy($filter->sort, $filter->direction)
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /** @param  string  $day  Y-m-d */
    public function activeOn(string $day): ?PackagePricePeriod
    {
        return $this->touching(PackagePricePeriod::query(), $day, $day)->where('is_active', true)->first();
    }

    /** The current state of the period, kept unchanged for others until the transaction ends. */
    public function lock(PackagePricePeriod $period): PackagePricePeriod
    {
        return PackagePricePeriod::query()->lockForUpdate()->findOrFail($period->getKey());
    }

    /** Another active period that shares at least one day. The lock makes a second admin wait, so call it in a transaction. */
    public function lockOverlapping(PackagePricePeriod $period): ?PackagePricePeriod
    {
        return $this->touching(PackagePricePeriod::query(), $period->from_date->toDateString(), $period->to_date->toDateString())
            ->where('is_active', true)
            ->when($period->exists, fn (Builder $query) => $query->whereKeyNot($period->getKey()))
            ->orderBy('from_date')
            ->lockForUpdate()
            ->first();
    }

    /** A date finds the periods that include that day; a number finds that percentage. */
    private function search(Builder $query, PeriodListFilter $filter): Builder
    {
        $day = $filter->date();

        return $day !== null
            ? $this->touching($query, $day, $day)
            : $query->where('percentage', $filter->percentage());
    }

    private function touching(Builder $query, string $from, string $to): Builder
    {
        return $query->whereDate('from_date', '<=', $to)->whereDate('to_date', '>=', $from);
    }
}
