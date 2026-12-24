<?php

namespace Modules\Vendor\Actions;

use Modules\Vendor\Models\B2bVendor;

final class ChangeVendorPassword
{
    public function handle(B2bVendor $vendor, string $password): void
    {
        $vendor->password = $password;
        $vendor->save();
    }
}
