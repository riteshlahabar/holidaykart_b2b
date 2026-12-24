<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user('web');

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => 'This account is switched off. Please contact the admin.']);
        }

        abort_unless($this->hasOneOf($user, $roles), 403, 'Unauthorized action.');

        return $next($request);
    }

    /** @param  list<string>  $roles */
    private function hasOneOf(User $user, array $roles): bool
    {
        foreach ($roles as $role) {
            $matches = match ($role) {
                'super_admin' => $user->isSuperAdmin(),
                'admin' => $user->isAdmin(),
                'content_manager' => $user->isContentManager(),
                'staff' => $user->isStaff(),
                default => false,
            };

            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
