<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\ChangePasswordRequest;
use Modules\Admin\Http\Requests\ProfileRequest;
use Modules\Admin\Repositories\UserRepository;

class ProfileController extends Controller
{
    public function __construct(private readonly UserRepository $users) {}

    public function show(Request $request): View
    {
        return view('admin.profile', ['user' => $request->user('web')]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $this->users->update($request->user('web'), $request->validated());

        return back()->with('success', 'Profile updated successfully.');
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $this->users->changePassword($request->user('web'), $request->validated('password'));
        $request->session()->regenerate();

        return back()->with('success', 'Password changed successfully.');
    }
}
