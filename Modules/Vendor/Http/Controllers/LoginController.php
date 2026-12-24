<?php

namespace Modules\Vendor\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Vendor\Actions\AuthenticateAgent;
use Modules\Vendor\Http\Requests\LoginRequest;
use Modules\Vendor\Support\LocalPath;

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $vendor = Auth::guard('agent')->user();

        if ($vendor) {
            return redirect()->route($vendor->canUsePanel() ? 'agent.dashboard' : 'agent.status');
        }

        if ($path = LocalPath::from($request->query('redirect'))) {
            redirect()->setIntendedUrl(url($path));
        }

        return view('agent::auth.login');
    }

    public function store(LoginRequest $request, AuthenticateAgent $authenticate): RedirectResponse
    {
        $vendor = $authenticate->handle(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            (string) $request->ip(),
        );
        $request->session()->regenerate();

        return $vendor->canUsePanel()
            ? redirect()->intended(route('agent.dashboard'))
            : redirect()->route('agent.status');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('agent')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('agent.login');
    }
}
