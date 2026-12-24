<?php

namespace Modules\Admin\Http\Requests;

class SortOrderRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['sort_order' => 'required|integer|min:0'];
    }
}
