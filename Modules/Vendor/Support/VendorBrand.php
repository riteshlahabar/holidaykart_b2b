<?php

namespace Modules\Vendor\Support;

use Modules\Shared\Contracts\PublicImageStore;
use Modules\Vendor\Models\B2bVendor;

/** The vendor's own letterhead, printed on PDFs instead of Holiday Kart's. */
final class VendorBrand
{
    public function __construct(private readonly PublicImageStore $images) {}

    /** @return array{name: string, logo_path: ?string, email: string, phone: string, address: string, gst_number: ?string} */
    public function for(B2bVendor $vendor): array
    {
        return [
            'name' => $vendor->business_name,
            'logo_path' => $this->images->absolutePath($vendor->logo_path),
            'email' => $vendor->email,
            'phone' => $vendor->phone,
            'address' => $vendor->addressLine(),
            'gst_number' => $vendor->gst_number,
        ];
    }
}
