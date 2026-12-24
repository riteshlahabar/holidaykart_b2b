<?php

namespace Modules\Admin\Http\Requests;

class TransferBookingFilterRequest extends AdminRequest
{
    protected $redirectRoute = 'admin.transfer-bookings.index';

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:pending,assigned,vendor_confirmed,confirmed,completed,cancelled',
            'b2b_vendor' => ['nullable', 'regex:/^(b2c|[1-9][0-9]{0,9})$/'],
        ];
    }
}
