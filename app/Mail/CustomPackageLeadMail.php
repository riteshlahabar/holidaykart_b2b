<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomPackageLeadMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $leadData;

    public array $meta;

    public function __construct(array $leadData, array $meta)
    {
        $this->leadData = $leadData;
        $this->meta = $meta;
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::get('site_name', 'HolidayKart');

        return new Envelope(
            subject: 'New custom package enquiry | '.$this->leadData['contact_name'].' | '.$siteName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom-package-lead',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
