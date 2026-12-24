<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Exceptions\VendorActionRefused;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Repositories\VendorRepository;
use Modules\Vendor\Services\VendorMailer;
use Modules\Vendor\Support\ReviewVersion;

final class ApproveVendor
{
    public function __construct(
        private readonly VendorRepository $vendors,
        private readonly VendorMailer $mailer,
    ) {}

    /** Returns false when the vendor could not be emailed. */
    public function handle(B2bVendor $vendor, string $reviewedVersion): bool
    {
        $vendor = DB::transaction(function () use ($vendor, $reviewedVersion) {
            $vendor = $this->vendors->lock($vendor);

            if ($vendor->isApproved()) {
                throw new VendorActionRefused('This vendor is already approved.');
            }

            if (! hash_equals(ReviewVersion::of($vendor), $reviewedVersion)) {
                throw new VendorActionRefused('The vendor changed these details or documents after you opened this page. Please check them again.');
            }

            $vendor->status = VendorStatus::Approved;
            $vendor->rejection_reason = null;
            $vendor->approved_at = now();
            $vendor->is_active = true;
            $vendor->save();

            return $vendor;
        });

        return $this->mailer->approved($vendor);
    }
}
