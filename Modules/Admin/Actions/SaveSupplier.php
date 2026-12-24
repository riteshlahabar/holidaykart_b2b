<?php

namespace Modules\Admin\Actions;

use App\Models\Vendor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Admin\Repositories\SupplierRepository;
use Modules\Admin\Repositories\TransferVehicleRepository;
use Modules\Admin\Repositories\TravelPackageRepository;

class SaveSupplier
{
    public function __construct(
        private readonly SupplierRepository $suppliers,
        private readonly TransferVehicleRepository $vehicles,
        private readonly TravelPackageRepository $packages,
    ) {}

    /**
     * @param  list<int|string>  $vehicleIds
     * @param  list<int|string>  $packageIds
     */
    public function handle(array $data, array $vehicleIds, array $packageIds, ?Vendor $supplier = null): void
    {
        $password = $data['password'] ?? null;
        unset($data['password']);

        if ($password !== null || $supplier === null) {
            // Without a typed password the account gets one nobody knows; the admin sets it later on the edit form.
            $data['password'] = Hash::make($password ?? Str::random(40));
        }

        DB::transaction(function () use ($data, $vehicleIds, $packageIds, $supplier): void {
            $saved = $supplier ? $this->suppliers->update($supplier, $data) : $this->suppliers->create($data);
            $this->vehicles->assignToSupplier($saved->id, $saved->handlesTransfer() ? $vehicleIds : []);
            $this->packages->assignToSupplier($saved->id, $saved->handlesPackage() ? $packageIds : []);
        });
    }
}
