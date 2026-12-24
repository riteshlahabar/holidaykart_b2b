<?php

namespace Modules\Admin\Http\Requests;

class InquiryReplyRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['reply' => 'required|string|max:5000'];
    }
}
