<?php

namespace Modules\Vendor\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Modules\Vendor\Enums\DocumentType;

/**
 * An approved vendor edits the profile. Email and PAN are not accepted, and a checked
 * document cannot be swapped; only a missing one, or the certificate of a new GST number, can be added.
 */
class ProfileRequest extends VendorFormRequest
{
    public function rules(): array
    {
        $vendor = $this->user('agent');
        $onFile = $vendor->documentTypesOnFile();
        $conditions = [];

        foreach (DocumentType::cases() as $type) {
            $conditions[$type->value] = Rule::prohibitedIf(in_array($type->value, $onFile, true));
        }

        if ($this->filled('gst_number') && $this->input('gst_number') !== $vendor->gst_number) {
            $conditions[DocumentType::GstCertificate->value] = 'required';
        }

        return Arr::except($this->detailRules($vendor), ['email', 'pan_number']) + $this->fileRules($conditions);
    }
}
