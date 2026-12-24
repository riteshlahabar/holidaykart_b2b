<?php

namespace Modules\Vendor\Http\Requests\Admin;

use Modules\Vendor\Http\Requests\VendorFormRequest;

class UpdateVendorRequest extends VendorFormRequest
{
    public function rules(): array
    {
        return $this->detailRules($this->route('b2b_vendor')) + $this->discountRules() + $this->fileRules();
    }
}
