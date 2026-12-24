<?php

namespace Modules\Admin\Repositories;

use Illuminate\Support\Collection;
use Modules\Vendor\Models\B2bVendor;

/** B2B vendor names for the filters on the booking lists. */
class AgentDirectory
{
    /** @return Collection<int, string> */
    public function names(): Collection
    {
        return B2bVendor::orderBy('business_name')->pluck('business_name', 'id');
    }
}
