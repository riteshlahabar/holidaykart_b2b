<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Booking\Http\Requests\Panel\ListBookingsRequest;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Repositories\AgentBookingTotals;

class ReportController extends Controller
{
    public function index(
        ListBookingsRequest $request,
        AgentBookingRepository $bookings,
        AgentBookingTotals $totals,
    ): View {
        $vendorId = (int) $request->user('agent')->getKey();
        $filters = $request->filters('created_at');

        return view('booking::panel.reports.index', [
            'filters' => $filters,
            'bookings' => $bookings->paginate($vendorId, $filters),
            'counts' => $totals->counts($vendorId, $filters),
            'sales' => $totals->sales($vendorId, $filters),
        ]);
    }
}
