<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\Password;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Services\VendorMailer;

final class SendPasswordLink
{
    public function __construct(private readonly VendorMailer $mailer) {}

    /** Says nothing about whether the email belongs to a vendor. */
    public function handle(string $email): void
    {
        Password::broker('agents')->sendResetLink(
            ['email' => $email],
            function (B2bVendor $vendor, string $token): void {
                $this->mailer->passwordLink($vendor, $token);
            },
        );
    }
}
