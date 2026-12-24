<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Repositories\VendorRepository;

final class ToggleVendor
{
    public function __construct(private readonly VendorRepository $vendors) {}

    public function handle(B2bVendor $vendor): B2bVendor
    {
        return DB::transaction(function () use ($vendor) {
            $vendor = $this->vendors->lock($vendor);
            $vendor->is_active = ! $vendor->is_active;
            $vendor->save();

            return $vendor;
        });
    }
}
