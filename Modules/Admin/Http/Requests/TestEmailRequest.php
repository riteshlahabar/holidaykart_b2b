<?php

namespace Modules\Admin\Http\Requests;

class TestEmailRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['test_email' => 'required|email|max:255'];
    }
}
