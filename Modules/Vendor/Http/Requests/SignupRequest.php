<?php

namespace Modules\Vendor\Http\Requests;

use Modules\Vendor\Support\PasswordRules;

class SignupRequest extends VendorFormRequest
{
    public function rules(): array
    {
        return $this->detailRules()
            + ['password' => PasswordRules::new()]
            + $this->fileRules([
                'pan_card' => 'required',
                'address_proof' => 'required',
                'gst_certificate' => 'required_with:gst_number',
            ]);
    }
}
