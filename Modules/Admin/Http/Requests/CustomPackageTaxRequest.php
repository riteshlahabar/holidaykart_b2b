<?php

namespace Modules\Admin\Http\Requests;

class CustomPackageTaxRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'tax_ids' => 'nullable|array',
            'tax_ids.*' => 'integer|exists:taxes,id',
        ];
    }

    /** @return list<int> */
    public function taxIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->validated('tax_ids') ?? [])));
    }
}
