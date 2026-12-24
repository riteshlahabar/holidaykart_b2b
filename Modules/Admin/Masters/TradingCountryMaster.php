<?php

namespace Modules\Admin\Masters;

use App\Models\TradingCountry;
use Modules\Admin\Http\Requests\TradingCountryRequest;
use Modules\Shared\MasterData\Column;

final class TradingCountryMaster extends AdminMaster
{
    public function path(): string
    {
        return 'trading-countries';
    }

    public function permission(): string
    {
        return 'packages';
    }

    public function model(): string
    {
        return TradingCountry::class;
    }

    public function formRequest(bool $editing): string
    {
        return TradingCountryRequest::class;
    }

    public function routeParameter(): string
    {
        return 'trading_country';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('code', 'Code'),
            Column::text('currency_code', 'Currency Code'),
            Column::text('currency_symbol', 'Currency Symbol'),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::active(),
        ];
    }
}
