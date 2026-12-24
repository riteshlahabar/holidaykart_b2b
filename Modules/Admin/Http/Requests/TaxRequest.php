<?php

namespace Modules\Admin\Http\Requests;

class TaxRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'percentage' => 'required|numeric|min:0|max:100',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function taxData(): array
    {
        return ['is_active' => $this->boolean('is_active', true)] + $this->validated();
    }
}
