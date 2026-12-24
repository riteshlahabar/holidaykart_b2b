<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Services\VendorFiles;
use Modules\Vendor\Support\VendorSubmission;

/** Used by the vendor's own profile and by admin. Each form request decides which fields are allowed. */
final class UpdateVendor
{
    public function __construct(private readonly VendorFiles $files) {}

    public function handle(B2bVendor $vendor, VendorSubmission $submission): void
    {
        DB::transaction(function () use ($vendor, $submission) {
            $vendor->fill($submission->details)->save();
            $this->files->save($vendor, $submission);
        });
    }
}
