<?php

namespace Modules\Admin\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Admin\Support\StaffPermissions;

class StaffRequest extends AdminRequest
{
    public function rules(): array
    {
        $id = $this->recordId('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'password' => [$id === null ? 'required' : 'nullable', 'string', 'max:72', Password::defaults()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(StaffPermissions::keys())],
        ];
    }
}
