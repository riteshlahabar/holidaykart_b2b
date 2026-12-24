<?php

namespace Modules\Vendor\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Vendor\Support\PasswordRules;

class ChangePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password:agent'],
            'password' => PasswordRules::new(),
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Please enter your current password.',
            'current_password.current_password' => 'The current password is not correct.',
            'password.required' => 'Please enter a new password.',
            'password.confirmed' => 'The two passwords do not match.',
        ];
    }
}
