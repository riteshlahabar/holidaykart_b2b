<?php

namespace Modules\Booking\Support\Voucher;

use App\Models\Booking;
use Illuminate\Support\Str;

/** "Voucher-Rahul Sharma.pdf", safe as a file name on every system and in the download header. */
final class VoucherFileName
{
    private const MAX_NAME = 80;

    public static function for(Booking $booking): string
    {
        // \p{C} drops line breaks and hidden characters, the rest is not allowed in Windows file names.
        $name = preg_replace(['/\p{C}+/u', '~[<>:"/\\\\|?*%]+~u', '/\s+/u'], ' ', mb_scrub((string) $booking->customer_name, 'UTF-8'));
        $name = trim(Str::limit(trim($name), self::MAX_NAME, '', preserveWords: true), ' .');

        return 'Voucher-'.($name !== '' ? $name : $booking->booking_id).'.pdf';
    }
}
