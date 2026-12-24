<?php

namespace Modules\Admin\Masters;

use App\Models\TransferSpot;
use Modules\Admin\Http\Requests\TransferSpotRequest;
use Modules\Shared\MasterData\Column;

final class TransferSpotMaster extends AdminMaster
{
    public function path(): string
    {
        return 'transfer-spots';
    }

    public function permission(): string
    {
        return 'transfer';
    }

    public function model(): string
    {
        return TransferSpot::class;
    }

    public function formRequest(bool $editing): string
    {
        return TransferSpotRequest::class;
    }

    public function routeParameter(): string
    {
        return 'transfer_spot';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::choice('type', 'Type', ['Airport' => 'airport', 'Hotel' => 'hotel', 'Landmark' => 'landmark', 'Other' => 'other']),
            Column::text('city', 'City'),
            Column::text('address', 'Address'),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::active(),
        ];
    }
}
