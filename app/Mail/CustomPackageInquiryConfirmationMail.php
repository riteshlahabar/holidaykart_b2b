<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomPackageInquiryConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $inquiryData;

    public function __construct(array $inquiryData)
    {
        $this->inquiryData = $inquiryData;
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::get('site_name', 'HolidayKart');

        return new Envelope(
            subject: 'We received your custom package inquiry | '.$siteName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-package-inquiry-confirmation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
