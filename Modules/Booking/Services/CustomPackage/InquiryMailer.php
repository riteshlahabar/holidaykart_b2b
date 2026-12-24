<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\Setting;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/** Sends inquiry emails after the page has been returned, so slow or failing mail never loses an inquiry. */
final class InquiryMailer
{
    public function toAdmin(Mailable $mail): void
    {
        $this->send(Setting::get('contact_email', config('mail.from.address')), $mail);
    }

    public function toCustomer(string $email, Mailable $mail): void
    {
        $this->send($email, $mail);
    }

    private function send(?string $email, Mailable $mail): void
    {
        if (blank($email)) {
            return;
        }

        dispatch(static function () use ($email, $mail) {
            try {
                Mail::to($email)->send($mail);
            } catch (\Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }
}
