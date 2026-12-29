<?php

namespace Modules\Booking\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Booking\Actions\Panel\CancelBooking;
use Modules\Booking\Actions\Panel\UpdateBookingDetails;
use Modules\Booking\Http\Requests\Panel\AgentBookingRequest;
use Modules\Booking\Http\Requests\Panel\ListBookingsRequest;
use Modules\Booking\Http\Requests\Panel\UpdateBookingRequest;
use Modules\Booking\Repositories\AgentBookingRepository;
use Modules\Booking\Services\Panel\PanelRupeeRates;
use Modules\Booking\Support\Panel\BookingClosedException;

class BookingController extends Controller
{
    public function index(ListBookingsRequest $request, AgentBookingRepository $bookings): View
    {
        $filters = $request->filters('travel_date');

        return view('booking::panel.bookings.index', [
            'filters' => $filters,
            'bookings' => $bookings->paginate((int) $request->user('agent')->getKey(), $filters),
        ]);
    }

    public function show(AgentBookingRequest $request, PanelRupeeRates $rupees): View
    {
        return view('booking::panel.bookings.show', [
            'booking' => $rupees->apply((int) $request->user('agent')->getKey(), collect([$request->booking()]))->sole(),
        ]);
    }

    public function update(UpdateBookingRequest $request, UpdateBookingDetails $update): RedirectResponse
    {
        try {
            $update->execute($request->booking(), $request->validated());
        } catch (BookingClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking updated successfully.');
    }

    public function cancel(AgentBookingRequest $request, CancelBooking $cancel): RedirectResponse
    {
        try {
            $cancel->execute($request->booking());
        } catch (BookingClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Booking cancelled.');
    }
}
