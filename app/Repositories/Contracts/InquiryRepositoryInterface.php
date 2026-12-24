<?php

namespace App\Repositories\Contracts;

use App\Models\Inquiry;

interface InquiryRepositoryInterface
{
    /**
     * Saves an unread inquiry for the admin, linked to the vendor who typed it in.
     *
     * @param  array{name: string, email: string, phone?: ?string, subject?: ?string, message: string}  $data
     */
    public function recordForVendor(int $vendorId, array $data): Inquiry;
}
