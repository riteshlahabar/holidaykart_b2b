<?php

namespace Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\BookingRepositoryInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Booking\Actions\Package\BookPackage;
use Modules\Booking\Http\Requests\Package\BookPackageRequest;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\Panel\PackagePanelBooking;
use Symfony\Component\HttpFoundation\Response;

class PackageBookingController extends Controller
{
    public function __construct(private readonly BookingRepositoryInterface $bookings) {}

    public function store(BookPackageRequest $request, BookPackage $book): RedirectResponse
    {
        $booking = $book->handle($request->user('agent'), $request->bookingData());

        return redirect()->route('booking.success', ['id' => $booking->booking_id])
            ->with('success', 'Booking saved.');
    }

    public function success(Request $request, string $id): View
    {
        $booking = $this->bookings->findForVendor($id, $request->user('agent')->id);

        return view('frontend.booking-success', ['booking' => $booking, 'result' => new PackagePanelBooking($booking)]);
    }

    public function pdf(Request $request, string $bookingId, TicketPdf $ticket): Response
    {
        $booking = $this->bookings->findForVendor($bookingId, $request->user('agent')->id);

        return $ticket->package($booking)->stream($booking->booking_id.'.pdf');
    }
}
