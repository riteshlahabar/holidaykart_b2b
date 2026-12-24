<?php

namespace Modules\Supplier\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Supplier\Http\Requests\LoginRequest;

class AuthController extends Controller
{
    public function showLoginForm(): RedirectResponse|View
    {
        return Auth::guard('vendor')->check() ? redirect()->route('vendor.bookings') : view('vendor.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated() + ['is_active' => true];

        if (! Auth::guard('vendor')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('vendor.bookings'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('vendor')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('vendor.login');
    }
}
