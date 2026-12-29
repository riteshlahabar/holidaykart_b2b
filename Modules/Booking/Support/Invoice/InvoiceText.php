<?php

namespace Modules\Booking\Support\Invoice;

/** Reads text from the details saved with a booking. Old bookings can miss a value or hold another type. */
final class InvoiceText
{
    public static function of(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    public static function list(mixed $values): string
    {
        return implode(', ', array_filter(array_map(self::of(...), is_array($values) ? $values : []), 'filled'));
    }
}
