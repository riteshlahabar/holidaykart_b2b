<?php

namespace Modules\Admin\Actions;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Repositories\TransferVehicleRepository;
use Modules\Admin\Repositories\TravelPackageRepository;

class DeleteSupplier
{
    public function __construct(
        private readonly DeleteRecord $deleteRecord,
        private readonly TransferVehicleRepository $vehicles,
        private readonly TravelPackageRepository $packages,
    ) {}

    public function handle(Vendor $supplier): void
    {
        DB::transaction(function () use ($supplier): void {
            $this->vehicles->assignToSupplier($supplier->id, []);
            $this->packages->assignToSupplier($supplier->id, []);
            $this->deleteRecord->handle($supplier);
        });
    }
}
