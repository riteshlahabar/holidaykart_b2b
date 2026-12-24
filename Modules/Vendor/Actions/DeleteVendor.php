<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Modules\Vendor\Exceptions\VendorActionRefused;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Repositories\VendorRepository;
use Modules\Vendor\Services\VendorFiles;

final class DeleteVendor
{
    public function __construct(
        private readonly VendorRepository $vendors,
        private readonly VendorFiles $files,
    ) {}

    public function handle(B2bVendor $vendor): void
    {
        DB::transaction(function () use ($vendor) {
            $vendor = $this->vendors->lock($vendor);

            if ($this->vendors->hasRecords($vendor)) {
                throw new VendorActionRefused('This vendor has bookings or other records and cannot be deleted. Switch it off instead.');
            }

            Password::broker('agents')->deleteToken($vendor);
            $this->files->deleteAllOf($vendor);
            $vendor->delete();
        });
    }
}
