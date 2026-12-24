<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomPackageInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $inquiryData;

    public array $meta;

    public function __construct(array $inquiryData, array $meta)
    {
        $this->inquiryData = $inquiryData;
        $this->meta = $meta;
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::get('site_name', 'HolidayKart');

        return new Envelope(
            subject: 'Custom Package Inquiry | '.$this->inquiryData['contact_name'].' | '.$siteName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-package-inquiry',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
