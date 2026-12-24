<?php

namespace Modules\Vendor\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Checked on every request, so a vendor switched off by admin loses access at once. */
class EnsureAgentApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $vendor = Auth::guard('agent')->user();

        if ($vendor?->canUsePanel()) {
            return $next($request);
        }

        $route = $vendor ? 'agent.status' : 'agent.login';

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Please log in with an approved vendor account.'], $vendor ? 403 : 401);
        }

        return $vendor ? redirect()->route($route) : redirect()->guest(route($route));
    }
}
