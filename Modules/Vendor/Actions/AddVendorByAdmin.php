<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Services\VendorFiles;
use Modules\Vendor\Services\VendorMailer;
use Modules\Vendor\Support\VendorSubmission;

/** Approved at once. The vendor chooses the password from an emailed link; admin never sees it. */
final class AddVendorByAdmin
{
    public function __construct(
        private readonly VendorFiles $files,
        private readonly VendorMailer $mailer,
    ) {}

    /** @return array{vendor: B2bVendor, mailed: bool} */
    public function handle(VendorSubmission $submission): array
    {
        $vendor = DB::transaction(function () use ($submission) {
            $vendor = new B2bVendor($submission->details);
            $vendor->status = VendorStatus::Approved;
            $vendor->is_active = true;
            $vendor->approved_at = now();
            $vendor->save();
            $this->files->save($vendor, $submission);

            return $vendor;
        });

        $token = Password::broker('agents')->createToken($vendor);

        return ['vendor' => $vendor, 'mailed' => $this->mailer->passwordLink($vendor, $token)];
    }
}
