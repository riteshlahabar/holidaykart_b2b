<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class PackageRequestInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $customerData;

    public Collection $activities;

    public Collection $transfers;

    public array $meta;

    public function __construct(array $customerData, Collection $activities, Collection $transfers, array $meta)
    {
        $this->customerData = $customerData;
        $this->activities = $activities;
        $this->transfers = $transfers;
        $this->meta = $meta;
    }

    public function envelope(): Envelope
    {
        $siteName = Setting::get('site_name', 'HolidayKart');

        return new Envelope(
            subject: 'Package Request | '.$this->customerData['customer_name'].' | '.$siteName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.package-request-inquiry',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
