<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user('web');

        if ($user === null) {
            return redirect()->route('admin.login');
        }

        abort_unless($user->hasPermission($permission), 403, 'Unauthorized. You do not have permission to access this section.');

        return $next($request);
    }
}
