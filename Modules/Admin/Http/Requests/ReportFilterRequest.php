<?php

namespace Modules\Admin\Http\Requests;

class ReportFilterRequest extends AdminRequest
{
    protected $redirectRoute = 'admin.reports.index';

    public function rules(): array
    {
        return [
            'status' => 'nullable|in:Pending,Confirmed,Completed,Cancelled',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }
}
