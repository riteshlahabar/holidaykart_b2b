<?php

namespace Modules\Admin\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Slows down password guessing: per account and address, and per address over all accounts. */
final class LoginLimiter
{
    private const PER_ACCOUNT = 5;

    private const PER_ADDRESS = 20;

    public static function register(string $name): void
    {
        RateLimiter::for($name, fn (Request $request) => [
            Limit::perMinute(self::PER_ACCOUNT)
                ->by($name.'|'.Str::lower($request->string('email')->value()).'|'.$request->ip())
                ->response(self::tooMany(...)),
            Limit::perMinute(self::PER_ADDRESS)->by($name.'|'.$request->ip())->response(self::tooMany(...)),
        ]);
    }

    private static function tooMany(Request $request, array $headers): RedirectResponse
    {
        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => 'Too many login attempts. Please try again in '.($headers['Retry-After'] ?? 60).' seconds.']);
    }
}
