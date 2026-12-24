<?php

namespace Modules\Vendor\Enums;

enum DocumentType: string
{
    case PanCard = 'pan_card';
    case AddressProof = 'address_proof';
    case GstCertificate = 'gst_certificate';

    public function label(): string
    {
        return match ($this) {
            self::PanCard => 'PAN card copy',
            self::AddressProof => 'Address proof',
            self::GstCertificate => 'GST certificate',
        };
    }
}
