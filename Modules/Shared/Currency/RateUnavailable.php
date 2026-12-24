<?php

namespace Modules\Shared\Currency;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** No usable rate is known between two currencies, so an amount must not be charged. */
final class RateUnavailable extends RuntimeException
{
    public const MESSAGE = 'Currency rate is not available right now. Please try again in a few minutes.';

    public static function between(string $from, string $to): self
    {
        return new self("No exchange rate from {$from} to {$to}.");
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() || $request->ajax()
            ? response()->json(['success' => false, 'message' => self::MESSAGE], 503)
            : back()->withInput()->withErrors(['payment' => self::MESSAGE]);
    }
}
