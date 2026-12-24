<?php

namespace Modules\Admin\Http\Requests;

class TradingCountryRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:10',
            'currency_code' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function countryData(): array
    {
        return [
            'is_active' => $this->boolean('is_active', true),
            'sort_order' => $this->integer('sort_order'),
        ] + $this->validated();
    }
}
