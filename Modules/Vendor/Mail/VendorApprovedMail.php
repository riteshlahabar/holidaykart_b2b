<?php

namespace Modules\Vendor\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\PublicUrl;

final class VendorApprovedMail extends Mailable
{
    public function __construct(public readonly B2bVendor $vendor) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Holiday Kart vendor account is approved');
    }

    public function content(): Content
    {
        return new Content(view: 'agent::emails.approved', with: [
            'url' => PublicUrl::route('agent.login'),
        ]);
    }
}
