<?php

namespace Tests\Concerns;

use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Models\B2bVendor;

trait ActsAsAgent
{
    protected function makeAgent(array $overrides = []): B2bVendor
    {
        static $n = 0;
        $n++;

        $vendor = new B2bVendor;
        $vendor->forceFill($overrides + [
            'business_name' => 'Raj Travels', 'name' => 'Raj', 'email' => "agent{$n}@example.test",
            'phone' => (string) (9000000000 + $n), 'password' => 'Secret-pass-1', 'pan_number' => 'ABCDE1234F',
            'address' => '1 Main Road', 'area' => 'Camp', 'city' => 'Pune', 'district' => 'Pune',
            'state' => 'Maharashtra', 'pincode' => '411001', 'status' => VendorStatus::Approved, 'is_active' => true,
        ])->save();

        return $vendor;
    }

    protected function actingAsAgent(array $overrides = []): B2bVendor
    {
        $vendor = $this->makeAgent($overrides);
        $this->actingAs($vendor, 'agent');

        return $vendor;
    }
}
