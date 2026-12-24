<?php

namespace Modules\Admin\Masters;

use App\Models\TransferVehicleType;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Actions\UpdateVehicleType;
use Modules\Admin\Http\Requests\TransferVehicleTypeRequest;
use Modules\Admin\Support\SlugMaker;
use Modules\Shared\MasterData\Column;

final class VehicleTypeMaster extends AdminMaster
{
    public function __construct(SlugMaker $slugs, private readonly UpdateVehicleType $update)
    {
        parent::__construct($slugs);
    }

    public function path(): string
    {
        return 'transfer-vehicle-types';
    }

    public function permission(): string
    {
        return 'transfer';
    }

    public function model(): string
    {
        return TransferVehicleType::class;
    }

    public function formRequest(bool $editing): string
    {
        return TransferVehicleTypeRequest::class;
    }

    public function routeParameter(): string
    {
        return 'transfer_vehicle_type';
    }

    public function columns(): array
    {
        return [
            Column::text('label', 'Label'),
            Column::text('slug', 'Key'),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::active(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        // Vehicles store the key, so a changed key must be carried over to them.
        $record ? $this->update->handle($record, $data) : parent::save($data, null);
    }
}
