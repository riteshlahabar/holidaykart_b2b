<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\LoginRequest;

class AuthController extends Controller
{
    public function showLoginForm(): RedirectResponse|View
    {
        return Auth::guard('web')->check() ? redirect()->route('admin.dashboard') : view('admin.auth.login');
    }

    /** @throws ValidationException */
    public function login(LoginRequest $request): RedirectResponse
    {
        if (! Auth::guard('web')->attemptWhen($request->validated(), fn (User $user) => $user->isActive(), $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('The provided credentials do not match our records.')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
