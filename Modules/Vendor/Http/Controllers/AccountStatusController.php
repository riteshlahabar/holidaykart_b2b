<?php

namespace Modules\Vendor\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Vendor\Actions\ResubmitVendor;
use Modules\Vendor\Http\Requests\ResubmitRequest;

class AccountStatusController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $vendor = $request->user('agent');

        return $vendor->canUsePanel()
            ? redirect()->route('agent.dashboard')
            : view('agent::status', ['vendor' => $vendor->load('documents')]);
    }

    public function update(ResubmitRequest $request, ResubmitVendor $resubmit): RedirectResponse
    {
        $resubmit->handle($request->user('agent'), $request->submission());

        return redirect()->route('agent.status')->with('success', 'Your details have been sent to Holiday Kart for approval.');
    }
}
