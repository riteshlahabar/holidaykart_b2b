<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\ReportFilterRequest;
use Modules\Admin\Services\SalesReport;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, SalesReport $report): View
    {
        return view('admin.reports.index', $report->build($request->validated()));
    }
}
