<?php

namespace Modules\Admin\Masters;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\TransferRouteRequest;
use Modules\Shared\MasterData\Column;

/** Photos, taxes and prices per vehicle stay on the edit page. */
final class TransferRouteMaster extends AdminMaster
{
    public function path(): string
    {
        return 'transfer-routes';
    }

    public function permission(): string
    {
        return 'transfer';
    }

    public function model(): string
    {
        return TransferRoute::class;
    }

    public function formRequest(bool $editing): string
    {
        return TransferRouteRequest::class;
    }

    public function routeParameter(): string
    {
        return 'transfer_route';
    }

    public function columns(): array
    {
        return [
            Column::text('title', 'Title'),
            Column::text('slug', 'Slug'),
            Column::lookup('trading_country_id', 'Trading Country', TradingCountry::class),
            Column::choice('category', 'Category', ['Arrival' => 'arrival', 'Departure' => 'departure', 'Intercity' => 'intercity']),
            Column::text('duration', 'Duration'),
            Column::lookup('pickup_spot_id', 'Pickup Spot', TransferSpot::class),
            Column::lookup('dropoff_spot_id', 'Drop-off Spot', TransferSpot::class),
            Column::text('pickup_label', 'Pickup Label'),
            Column::text('dropoff_label', 'Drop-off Label'),
            Column::text('description', 'Description'),
            Column::number('base_price', 'Base Price')->default(0),
            Column::number('admin_commission', 'Admin Commission')->default(0),
            Column::number('discount', 'Discount')->default(0),
            Column::info('price', 'Price'),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::active(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        if ($record === null) {
            $data += ['gallery_images' => [], 'allowed_vehicle_ids' => [], 'vehicle_prices' => []];
        }

        if (isset($data['base_price']) || isset($data['admin_commission'])) {
            $data['price'] = (float) ($data['base_price'] ?? $record?->base_price)
                + (float) ($data['admin_commission'] ?? $record?->admin_commission);
        }

        parent::save($this->withSlug($data, $record, 'title'), $record);
    }
}
