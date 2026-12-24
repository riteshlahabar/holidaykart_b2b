<?php

namespace Modules\Admin\Http\Requests;

class TableFixRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'tables' => 'required|array',
            'tables.*' => 'string|max:64',
        ];
    }
}
