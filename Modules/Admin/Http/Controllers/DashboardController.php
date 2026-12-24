<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Admin\Services\DashboardSummary;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardSummary $summary): View
    {
        return view('admin.dashboard', $summary->for($request->user('web')));
    }
}
