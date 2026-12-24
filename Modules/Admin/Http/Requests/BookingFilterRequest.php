<?php

namespace Modules\Admin\Http\Requests;

class BookingFilterRequest extends AdminRequest
{
    protected $redirectRoute = 'admin.bookings.index';

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'package_id' => 'nullable|integer',
            'status' => 'nullable|in:pending,confirmed,cancelled,completed',
            'b2b_vendor' => ['nullable', 'regex:/^(b2c|[1-9][0-9]{0,9})$/'],
        ];
    }
}
