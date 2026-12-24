<?php

namespace Modules\Vendor\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\PublicUrl;

final class VendorRejectedMail extends Mailable
{
    public function __construct(public readonly B2bVendor $vendor) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your Holiday Kart vendor request needs a correction');
    }

    public function content(): Content
    {
        return new Content(view: 'agent::emails.rejected', with: [
            'url' => PublicUrl::route('agent.login'),
        ]);
    }
}
