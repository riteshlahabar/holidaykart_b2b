<?php

namespace Modules\Booking\Support;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\TransferBooking;
use Illuminate\Mail\Mailables\Address;
use Modules\Vendor\Models\B2bVendor;

/** The name the end customer sees in messages: the vendor who sold the trip. */
final class SellerName
{
    /** Bookings made on the old B2C site have no vendor, so they keep Holiday Kart's name. */
    public static function of(Booking|TransferBooking $booking): string
    {
        return self::ofVendor($booking->b2bVendor);
    }

    public static function ofVendor(?B2bVendor $vendor): string
    {
        return $vendor?->business_name ?: Setting::get('site_name', 'HolidayKart');
    }

    /** The mail server only accepts our own address, so only the name changes. */
    public static function mailFrom(string $name): Address
    {
        return new Address(config('mail.from.address'), $name);
    }
}
