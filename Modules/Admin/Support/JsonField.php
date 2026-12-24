<?php

namespace Modules\Admin\Support;

/** Reads form builders that post their rows as one JSON string. */
final class JsonField
{
    public static function decode(mixed $value): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
