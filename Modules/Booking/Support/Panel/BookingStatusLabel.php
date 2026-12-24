<?php

namespace Modules\Booking\Support\Panel;

/** Package and transfer tables spell the same statuses differently; the panel shows one set. */
final class BookingStatusLabel
{
    public const LABELS = [
        'pending' => 'Pending',
        'assigned' => 'Assigned to supplier',
        'vendor_confirmed' => 'Supplier confirmed',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    private const COLOURS = [
        'pending' => 'warning',
        'assigned' => 'info',
        'vendor_confirmed' => 'info',
        'confirmed' => 'success',
        'completed' => 'primary',
        'cancelled' => 'danger',
    ];

    /** Statuses the admin report also counts as confirmed. */
    public const CONFIRMED = ['confirmed', 'completed', 'approved', 'vendor_confirmed'];

    public static function key(?string $status): string
    {
        return str_replace(' ', '_', strtolower(trim((string) $status))) ?: 'pending';
    }

    public static function label(?string $status): string
    {
        $key = self::key($status);

        return self::LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function colour(?string $status): string
    {
        return self::COLOURS[self::key($status)] ?? 'secondary';
    }
}
