<?php

namespace Modules\Vendor\View;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Vendor\Repositories\VendorRepository;

/** Supplies the number beside "B2B Vendors" in the admin menu. */
final class PendingVendorComposer
{
    public function __construct(private readonly VendorRepository $vendors) {}

    public function compose(View $view): void
    {
        $allowed = Auth::guard('web')->user()?->hasPermission('b2b_vendors');

        $view->with('pendingVendorCount', $allowed ? $this->vendors->pendingCount() : 0);
    }
}
