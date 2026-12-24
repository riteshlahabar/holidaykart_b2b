<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Repositories\AgentBookingTotals;
use Modules\Booking\Repositories\AgentInquiryRepository;
use Modules\Booking\Support\Panel\BookingFilters;

class DashboardController extends Controller
{
    private const RECENT = 10;

    public function index(
        Request $request,
        AgentBookingRepository $bookings,
        AgentBookingTotals $totals,
        AgentInquiryRepository $inquiries,
    ): View {
        $vendorId = (int) $request->user('agent')->getKey();
        $all = new BookingFilters;

        return view('booking::panel.dashboard', [
            'counts' => $totals->counts($vendorId, $all),
            'sales' => $totals->sales($vendorId, $all),
            'inquiryCount' => $inquiries->count($vendorId),
            'recentBookings' => $bookings->recent($vendorId, self::RECENT),
        ]);
    }
}
