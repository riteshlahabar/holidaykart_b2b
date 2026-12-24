<?php

namespace Modules\Vendor\Http\Requests\Admin;

use Modules\Vendor\Http\Requests\VendorFormRequest;

class StoreVendorRequest extends VendorFormRequest
{
    public function rules(): array
    {
        return $this->detailRules() + $this->discountRules() + $this->fileRules();
    }
}
