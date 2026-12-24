<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;

class ProfileRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user('web')->id)],
        ];
    }
}
