<?php

namespace Modules\Admin\Masters;

use App\Models\TransferVehicle;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\TransferVehicleRequest;
use Modules\Shared\MasterData\Column;

final class VehicleMaster extends AdminMaster
{
    public function path(): string
    {
        return 'transfer-vehicles';
    }

    public function permission(): string
    {
        return 'transfer';
    }

    public function model(): string
    {
        return TransferVehicle::class;
    }

    public function formRequest(bool $editing): string
    {
        return TransferVehicleRequest::class;
    }

    public function routeParameter(): string
    {
        return 'transfer_vehicle';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('vehicle_type', 'Vehicle Type Key'),
            Column::integer('capacity', 'Capacity'),
            Column::integer('luggage_capacity', 'Luggage Capacity'),
            Column::number('price', 'Price')->default(0),
            Column::text('description', 'Description'),
            Column::yesNo('available_for_activity', 'Available For Activity'),
            Column::integer('activity_capacity', 'Activity Capacity'),
            Column::yesNo('is_luxury', 'Luxury'),
            Column::text('cancel_policy_1', 'Cancel Policy 1'),
            Column::text('cancel_policy_2', 'Cancel Policy 2'),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::active(),
        ];
    }

    public function checkedTogether(): array
    {
        return [['available_for_activity', 'activity_capacity']];
    }

    public function save(array $data, ?Model $record): void
    {
        if (! ($data['available_for_activity'] ?? $record?->available_for_activity)) {
            $data['activity_capacity'] = null;
        }

        parent::save($data, $record);
    }
}
