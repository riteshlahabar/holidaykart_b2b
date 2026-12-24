<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Services\VendorFiles;
use Modules\Vendor\Services\VendorMailer;
use Modules\Vendor\Support\VendorSubmission;

/** A travel agent signs up and waits for approval. */
final class RegisterVendor
{
    public function __construct(
        private readonly VendorFiles $files,
        private readonly VendorMailer $mailer,
    ) {}

    public function handle(VendorSubmission $submission): B2bVendor
    {
        $vendor = DB::transaction(function () use ($submission) {
            $vendor = new B2bVendor($submission->details);
            $vendor->status = VendorStatus::Pending;
            $vendor->is_active = true;
            $vendor->save();
            $this->files->save($vendor, $submission);

            return $vendor;
        });

        $this->mailer->signedUp($vendor);

        return $vendor;
    }
}
