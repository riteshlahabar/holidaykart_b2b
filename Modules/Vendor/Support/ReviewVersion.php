<?php

namespace Modules\Vendor\Support;

use Modules\Vendor\Models\B2bVendor;

/** Marks what the admin saw, so details or documents changed during the review are never approved unseen. */
final class ReviewVersion
{
    public static function of(B2bVendor $vendor): string
    {
        return hash('sha256', json_encode([
            $vendor->getKey(),
            $vendor->updated_at?->toIso8601String(),
            $vendor->documents()->orderBy('id')->pluck('path')->all(),
        ], JSON_THROW_ON_ERROR));
    }
}
