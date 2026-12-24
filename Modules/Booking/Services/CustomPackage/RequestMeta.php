<?php

namespace Modules\Booking\Services\CustomPackage;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Where and when an inquiry was sent, shown at the foot of the admin email. */
final class RequestMeta
{
    /** @return array{submitted_at: Carbon, page_url: string, ip: ?string, user_agent: ?string} */
    public static function from(Request $request, string $fallbackUrl): array
    {
        return [
            'submitted_at' => now(),
            'page_url' => $request->headers->get('referer') ?: $fallbackUrl,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];
    }
}
