<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Exceptions\VendorActionRefused;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Repositories\VendorRepository;
use Modules\Vendor\Services\VendorFiles;
use Modules\Vendor\Services\VendorMailer;
use Modules\Vendor\Support\VendorSubmission;

/** A vendor who is not approved yet corrects the request and waits for approval again. */
final class ResubmitVendor
{
    public function __construct(
        private readonly VendorRepository $vendors,
        private readonly VendorFiles $files,
        private readonly VendorMailer $mailer,
    ) {}

    public function handle(B2bVendor $vendor, VendorSubmission $submission): void
    {
        $wasRejected = DB::transaction(function () use (&$vendor, $submission) {
            $vendor = $this->vendors->lock($vendor);

            if ($vendor->isApproved() || ! $vendor->is_active) {
                throw new VendorActionRefused('These details can no longer be changed here.');
            }

            $wasRejected = $vendor->status === VendorStatus::Rejected;
            $vendor->fill($submission->details);
            $vendor->status = VendorStatus::Pending;
            $vendor->rejection_reason = null;
            $vendor->save();
            $this->files->save($vendor, $submission);

            return $wasRejected;
        });

        if ($wasRejected) {
            $this->mailer->signedUp($vendor);
        }
    }
}
