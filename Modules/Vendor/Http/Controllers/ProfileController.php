<?php

namespace Modules\Vendor\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Modules\Shared\Contracts\PublicImageStore;
use Modules\Vendor\Actions\ChangeVendorPassword;
use Modules\Vendor\Actions\UpdateVendor;
use Modules\Vendor\Http\Requests\ChangePasswordRequest;
use Modules\Vendor\Http\Requests\ProfileRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function __construct(private readonly PrivateDocumentStore $store) {}

    public function edit(Request $request, PublicImageStore $images): View
    {
        $vendor = $request->user('agent')->load('documents');

        return view('agent::profile', ['vendor' => $vendor, 'logoUrl' => $images->url($vendor->logo_path)]);
    }

    public function update(ProfileRequest $request, UpdateVendor $update): RedirectResponse
    {
        $update->handle($request->user('agent'), $request->submission());

        return redirect()->route('agent.profile.edit')->with('success', 'Your profile has been saved.');
    }

    public function password(ChangePasswordRequest $request, ChangeVendorPassword $change): RedirectResponse
    {
        $change->handle($request->user('agent'), $request->string('password')->toString());
        $request->session()->regenerate();

        return redirect()->route('agent.profile.edit')->with('success', 'Your password has been changed.');
    }

    /** Looked up among the vendor's own documents, so another vendor's id gives 404. */
    public function document(Request $request, string $document): StreamedResponse
    {
        $file = $request->user('agent')->documents()->findOrFail($document);

        return $this->store->response($file->path, $file->original_name);
    }
}
