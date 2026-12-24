<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class SupplierRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('vendors', 'email')->ignore($this->recordId('vendor'))],
            'password' => 'nullable|string|min:8|max:72',
            'phone' => 'nullable|string|max:50',
            'whatsapp_number' => 'nullable|string|max:50',
            'line_number' => 'nullable|string|max:50',
            'is_active' => 'nullable',
            'vendor_type' => 'required|in:transfer,package,both',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'integer|exists:transfer_vehicles,id',
            'packages' => 'nullable|array',
            'packages.*' => 'integer|exists:travel_packages,id',
        ];
    }

    public function supplierData(): array
    {
        return ['is_active' => $this->has('is_active')]
            + $this->safe()->only(['name', 'email', 'password', 'phone', 'whatsapp_number', 'line_number', 'vendor_type']);
    }
}
