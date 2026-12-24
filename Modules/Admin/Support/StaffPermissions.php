<?php

namespace Modules\Admin\Support;

final class StaffPermissions
{
    public const LABELS = [
        'destinations' => 'Manage Destinations',
        'hotels' => 'Manage Hotels',
        'packages' => 'Manage Packages',
        'transfer' => 'Manage Transfer (Routes/Vehicles)',
        'blog' => 'Manage Blog Posts & Categories',
        'media' => 'Manage Media Manager',
        'inquiries' => 'Manage Inquiries',
        'bookings' => 'View Bookings (Package & Transfer)',
        'reports' => 'View Reports',
        'vendors' => 'Manage Suppliers',
        'b2b_vendors' => 'Manage B2B Vendors',
        'settings' => 'Manage Global Settings & SMTP',
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }
}
