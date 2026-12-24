<?php

namespace Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a password changes, every other browser logged in to that account is logged out.
 * Laravel's own AuthenticateSession covers one guard; this site has three.
 */
final class EndSessionAfterPasswordChange
{
    private const GUARDS = ['web', 'agent', 'vendor'];

    public function __construct(private readonly Factory $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::GUARDS as $guard) {
            $this->check($request, $guard);
        }

        $response = $next($request);

        // Keeps the browser that changed the password logged in.
        array_map(fn (string $guard) => $this->remember($request, $guard), self::GUARDS);

        return $response;
    }

    private function check(Request $request, string $guardName): void
    {
        $guard = $this->auth->guard($guardName);
        $user = $guard->user();

        if ($user === null) {
            return;
        }

        $known = $guard->viaRemember()
            ? explode('|', (string) $request->cookies->get($guard->getRecallerName()))[2] ?? ''
            : $request->session()->get($this->key($guardName, $user));

        $current = $guard->hashPasswordForCookie($user->getAuthPassword());

        if ($known !== null && ! hash_equals($current, (string) $known)) {
            $guard->logoutCurrentDevice();
            $request->session()->forget($this->key($guardName, $user));
            $request->session()->regenerate();
        }
    }

    private function remember(Request $request, string $guardName): void
    {
        $guard = $this->auth->guard($guardName);

        if ($user = $guard->user()) {
            $request->session()->put($this->key($guardName, $user), $guard->hashPasswordForCookie($user->getAuthPassword()));
        }
    }

    private function key(string $guardName, Authenticatable $user): string
    {
        return "password_check_{$guardName}_{$user->getAuthIdentifier()}";
    }
}
