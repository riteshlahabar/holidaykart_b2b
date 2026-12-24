<?php

namespace App\Repositories\Eloquent;

use App\Models\Inquiry;
use App\Repositories\Contracts\InquiryRepositoryInterface;

class InquiryRepository implements InquiryRepositoryInterface
{
    public function recordForVendor(int $vendorId, array $data): Inquiry
    {
        $inquiry = new Inquiry($data);
        $inquiry->status = 'unread';
        $inquiry->b2bVendor()->associate($vendorId);
        $inquiry->save();

        return $inquiry;
    }
}
