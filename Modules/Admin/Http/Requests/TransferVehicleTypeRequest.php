<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class TransferVehicleTypeRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'label' => 'required|string|max:120',
            'slug' => [
                'required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('transfer_vehicle_types', 'slug')->ignore($this->recordId('transfer_vehicle_type')),
            ],
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function typeData(): array
    {
        return [
            'is_active' => $this->boolean('is_active'),
            'sort_order' => $this->integer('sort_order'),
        ] + $this->validated();
    }
}
