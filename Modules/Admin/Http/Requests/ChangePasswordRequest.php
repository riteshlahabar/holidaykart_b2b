<?php

namespace Modules\Admin\Http\Requests;

class ChangePasswordRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }
}
