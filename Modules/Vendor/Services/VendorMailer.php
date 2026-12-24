<?php

namespace Modules\Vendor\Services;

use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Vendor\Mail\SetPasswordMail;
use Modules\Vendor\Mail\VendorApprovedMail;
use Modules\Vendor\Mail\VendorRejectedMail;
use Modules\Vendor\Mail\VendorSignedUpMail;
use Modules\Vendor\Models\B2bVendor;
use Throwable;

/** Every method returns false when the mail could not be sent. A mail problem never stops the work itself. */
final class VendorMailer
{
    public function signedUp(B2bVendor $vendor): bool
    {
        $adminEmail = Setting::get('contact_email', config('mail.from.address'));

        return filled($adminEmail) && $this->send($adminEmail, new VendorSignedUpMail($vendor), $vendor);
    }

    public function approved(B2bVendor $vendor): bool
    {
        return $this->send($vendor->email, new VendorApprovedMail($vendor), $vendor);
    }

    public function rejected(B2bVendor $vendor): bool
    {
        return $this->send($vendor->email, new VendorRejectedMail($vendor), $vendor);
    }

    public function passwordLink(B2bVendor $vendor, string $token): bool
    {
        return $this->send($vendor->email, new SetPasswordMail($vendor, $token), $vendor);
    }

    private function send(string $to, Mailable $mail, B2bVendor $vendor): bool
    {
        try {
            Mail::to($to)->send($mail);

            return true;
        } catch (Throwable $e) {
            // The exception text can hold an email address, so only its class is logged.
            Log::warning('Vendor email could not be sent.', [
                'mail' => class_basename($mail),
                'b2b_vendor_id' => $vendor->getKey(),
                'error' => $e::class,
            ]);

            return false;
        }
    }
}
