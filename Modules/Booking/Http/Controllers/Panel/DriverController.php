<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Modules\Booking\Actions\Panel\SaveDriverDetails;
use Modules\Booking\Actions\Panel\SendDriverDetails;
use Modules\Booking\Http\Requests\Panel\AgentBookingRequest;
use Modules\Booking\Http\Requests\Panel\DriverDetailsRequest;
use Modules\Booking\Support\Panel\BookingClosedException;

class DriverController extends Controller
{
    public function update(DriverDetailsRequest $request, SaveDriverDetails $save): RedirectResponse
    {
        try {
            $save->execute($request->booking(), $request->validated());
        } catch (BookingClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Driver details saved.');
    }

    public function send(AgentBookingRequest $request, SendDriverDetails $send): RedirectResponse
    {
        try {
            $result = $send->execute($request->booking(), $request->user('agent')->business_name);
        } catch (BookingClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
