<?php

namespace Modules\Vendor\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Vendor\Actions\ApproveVendor;
use Modules\Vendor\Actions\RejectVendor;
use Modules\Vendor\Actions\ToggleVendor;
use Modules\Vendor\Http\Requests\Admin\RejectVendorRequest;
use Modules\Vendor\Models\B2bVendor;

class VendorApprovalController extends Controller
{
    public function approve(Request $request, B2bVendor $b2bVendor, ApproveVendor $approve): RedirectResponse
    {
        return $this->decided('Vendor approved.', $approve->handle($b2bVendor, $request->string('reviewed_version')->toString()));
    }

    public function reject(RejectVendorRequest $request, B2bVendor $b2bVendor, RejectVendor $reject): RedirectResponse
    {
        return $this->decided('Vendor rejected.', $reject->handle($b2bVendor, $request->validated('rejection_reason')));
    }

    public function toggle(B2bVendor $b2bVendor, ToggleVendor $toggle): RedirectResponse
    {
        $vendor = $toggle->handle($b2bVendor);

        return back()->with('success', $vendor->business_name.' is now '.($vendor->is_active ? 'active.' : 'inactive.'));
    }

    private function decided(string $message, bool $mailed): RedirectResponse
    {
        $response = back()->with('success', $message);

        return $mailed ? $response : $response->with('error', 'The email to the vendor could not be sent. Please inform them yourself.');
    }
}
