<?php

namespace Modules\Vendor\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PasswordLinkRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:190']];
    }

    public function messages(): array
    {
        return ['email.required' => 'Please enter your email.'];
    }
}
