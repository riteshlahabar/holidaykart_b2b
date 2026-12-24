<?php

namespace Modules\Vendor\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Vendor\Actions\ResetVendorPassword;
use Modules\Vendor\Actions\SendPasswordLink;
use Modules\Vendor\Http\Requests\PasswordLinkRequest;
use Modules\Vendor\Http\Requests\SetPasswordRequest;

class PasswordController extends Controller
{
    public function request(): View
    {
        return view('agent::auth.forgot-password');
    }

    public function email(PasswordLinkRequest $request, SendPasswordLink $sendLink): RedirectResponse
    {
        $email = $request->string('email')->toString();

        // Sent after the response, so the time taken does not show whether the email is registered.
        defer(fn () => $sendLink->handle($email));

        return back()->with('success', 'If this email is registered, a link to set your password has been sent to it. The link works for 60 minutes.');
    }

    public function edit(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('agent::auth.set-password', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function update(SetPasswordRequest $request, ResetVendorPassword $reset): RedirectResponse
    {
        return $reset->handle($request->validated())
            ? redirect()->route('agent.login')->with('success', 'Your password is set. Please log in.')
            : redirect()->route('agent.password.request')->with('error', 'This link is wrong or has expired. Please ask for a new one.');
    }
}
