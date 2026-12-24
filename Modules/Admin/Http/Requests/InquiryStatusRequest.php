<?php

namespace Modules\Admin\Http\Requests;

class InquiryStatusRequest extends AdminRequest
{
    public function rules(): array
    {
        return ['status' => 'required|in:unread,read,replied,deal_done,canceled'];
    }
}
