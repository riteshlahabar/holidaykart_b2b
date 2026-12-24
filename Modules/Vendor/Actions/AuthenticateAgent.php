<?php

namespace Modules\Vendor\Actions;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Modules\Vendor\Models\B2bVendor;

final class AuthenticateAgent
{
    private const MAX_ATTEMPTS = 5;

    /** @throws ValidationException */
    public function handle(string $email, string $password, string $ip): B2bVendor
    {
        $key = 'agent-login:'.sha1(mb_strtolower($email).'|'.$ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $guard = Auth::guard('agent');

        if (! $guard->attempt(['email' => $email, 'password' => $password])) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'The email or password is not correct.']);
        }

        RateLimiter::clear($key);

        return $guard->user();
    }
}
