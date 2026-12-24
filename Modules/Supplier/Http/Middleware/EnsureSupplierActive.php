<?php

namespace Modules\Supplier\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs out a supplier whom the admin has switched off while they were logged in. */
class EnsureSupplierActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user('vendor')?->is_active) {
            Auth::guard('vendor')->logout();
            $request->session()->regenerate();

            return redirect()->route('vendor.login')->withErrors(['email' => 'Your account is not active. Please contact us.']);
        }

        return $next($request);
    }
}
