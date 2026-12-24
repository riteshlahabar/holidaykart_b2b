<?php

namespace Modules\Admin\Repositories;

use App\Models\TradingCountry;
use Illuminate\Database\Eloquent\Collection;

class TradingCountryRepository extends MasterRepository
{
    protected function model(): string
    {
        return TradingCountry::class;
    }

    public function all(): Collection
    {
        return $this->query()->orderBy('sort_order')->orderBy('name')->get();
    }

    public function active(): Collection
    {
        return $this->query()->active()->get();
    }

    /** @return list<string> Currencies that need a rate to rupees. */
    public function foreignCurrencies(): array
    {
        return $this->query()->pluck('currency_code')
            ->map(fn (string $code) => strtoupper(trim($code)))
            ->reject(fn (string $code) => $code === '' || $code === 'INR')
            ->unique()->sort()->values()->all();
    }
}
