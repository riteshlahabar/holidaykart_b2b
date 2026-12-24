<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Exceptions\VendorActionRefused;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Repositories\VendorRepository;
use Modules\Vendor\Services\VendorMailer;

final class RejectVendor
{
    public function __construct(
        private readonly VendorRepository $vendors,
        private readonly VendorMailer $mailer,
    ) {}

    /** Returns false when the vendor could not be emailed. */
    public function handle(B2bVendor $vendor, string $reason): bool
    {
        $vendor = DB::transaction(function () use ($vendor, $reason) {
            $vendor = $this->vendors->lock($vendor);

            if ($vendor->status !== VendorStatus::Pending) {
                throw new VendorActionRefused('Only a pending request can be rejected. To stop an approved vendor, switch it off instead.');
            }

            $vendor->status = VendorStatus::Rejected;
            $vendor->rejection_reason = $reason;
            $vendor->save();

            return $vendor;
        });

        return $this->mailer->rejected($vendor);
    }
}
