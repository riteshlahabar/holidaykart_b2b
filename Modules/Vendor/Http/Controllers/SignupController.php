<?php

namespace Modules\Vendor\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Vendor\Actions\RegisterVendor;
use Modules\Vendor\Http\Requests\SignupRequest;

class SignupController extends Controller
{
    public function show(): View|RedirectResponse
    {
        return Auth::guard('agent')->check()
            ? redirect()->route('agent.login')
            : view('agent::auth.signup');
    }

    public function store(SignupRequest $request, RegisterVendor $register): RedirectResponse
    {
        Auth::guard('agent')->login($register->handle($request->submission()));
        $request->session()->regenerate();

        return redirect()->route('agent.status')->with('success', 'Thank you. Your request has been sent to Holiday Kart.');
    }
}
