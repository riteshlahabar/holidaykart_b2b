<?php

namespace Modules\Admin\Http\Requests;

class TransferSpotRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => 'required|in:airport,hotel,landmark,other',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function spotData(): array
    {
        return [
            'is_active' => $this->boolean('is_active'),
            'sort_order' => $this->integer('sort_order'),
        ] + $this->validated();
    }
}
