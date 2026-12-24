<?php

namespace Modules\Admin\Http\Requests;

class WhatsappTestRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'test_phone' => 'required|string|max:50',
            'include_pdf' => 'nullable|boolean',
        ];
    }
}
