<?php

namespace Modules\Vendor\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/** An admin action that a business rule does not allow. Shown on screen, not logged. */
final class VendorActionRefused extends RuntimeException implements ShouldntReport
{
    public function render(): RedirectResponse
    {
        return back()->with('error', $this->getMessage());
    }
}
