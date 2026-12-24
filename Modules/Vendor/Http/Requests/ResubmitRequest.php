<?php

namespace Modules\Vendor\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Vendor\Models\B2bVendor;

/** A vendor who is not approved yet corrects the sign-up. Documents already on file may be kept. */
class ResubmitRequest extends VendorFormRequest
{
    public function authorize(): bool
    {
        return $this->vendor()->is_active && ! $this->vendor()->isApproved();
    }

    public function rules(): array
    {
        $vendor = $this->vendor();
        $onFile = $vendor->documentTypesOnFile();
        $gstChanged = $this->input('gst_number') !== $vendor->gst_number;
        $needsCertificate = $gstChanged || ! in_array('gst_certificate', $onFile, true);

        return $this->detailRules($vendor) + $this->fileRules([
            'pan_card' => Rule::requiredIf(! in_array('pan_card', $onFile, true)),
            'address_proof' => Rule::requiredIf(! in_array('address_proof', $onFile, true)),
            'gst_certificate' => Rule::requiredIf($this->filled('gst_number') && $needsCertificate),
        ]);
    }

    private function vendor(): B2bVendor
    {
        return $this->user('agent');
    }
}
