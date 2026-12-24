<?php

namespace Modules\Vendor\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RejectVendorRequest extends FormRequest
{
    public function rules(): array
    {
        return ['rejection_reason' => ['required', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return ['rejection_reason.required' => 'Please enter the reason. The vendor will see it.'];
    }
}
