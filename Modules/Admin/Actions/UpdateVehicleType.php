<?php

namespace Modules\Admin\Actions;

use App\Models\TransferVehicleType;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Repositories\TransferVehicleRepository;
use Modules\Admin\Repositories\TransferVehicleTypeRepository;

/** Vehicles store the slug of their type, so a changed slug is carried over to them. */
class UpdateVehicleType
{
    public function __construct(
        private readonly TransferVehicleTypeRepository $types,
        private readonly TransferVehicleRepository $vehicles,
    ) {}

    public function handle(TransferVehicleType $type, array $data): void
    {
        $oldSlug = $type->slug;

        DB::transaction(function () use ($type, $data, $oldSlug): void {
            $this->types->update($type, $data);

            if ($oldSlug !== $type->slug) {
                $this->vehicles->renameType($oldSlug, $type->slug);
            }
        });
    }
}
