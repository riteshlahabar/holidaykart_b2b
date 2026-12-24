<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TransferBooking;
use Illuminate\View\View;
use Modules\Admin\Http\Requests\TransferBookingFilterRequest;
use Modules\Admin\Repositories\AgentDirectory;
use Modules\Admin\Repositories\TransferBookingRepository;
use Modules\Admin\Services\BookingDocuments;
use Modules\Admin\Support\BookingFilter;
use Modules\Admin\Support\BookingMoney;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Transfer bookings, view only. */
class TransferBookingController extends Controller
{
    public function __construct(
        private readonly TransferBookingRepository $bookings,
        private readonly BookingDocuments $documents,
    ) {}

    public function index(TransferBookingFilterRequest $request, AgentDirectory $agents): View
    {
        return view('admin.transfer.bookings.index', [
            'bookings' => $this->bookings->paginate(BookingFilter::fromArray($request->validated())),
            'agents' => $agents->names(),
        ]);
    }

    public function show(TransferBooking $transferBooking): View
    {
        $booking = $this->bookings->withDetails($transferBooking);

        return view('admin.transfer.bookings.show', [
            'booking' => $booking,
            'money' => BookingMoney::ofTransfer($booking),
            'documents' => $this->documents->list($booking),
        ]);
    }

    public function airTicket(TransferBooking $transferBooking): StreamedResponse
    {
        return $this->documents->response($transferBooking, 'air_ticket');
    }

    public function hotelBooking(TransferBooking $transferBooking): StreamedResponse
    {
        return $this->documents->response($transferBooking, 'hotel_booking');
    }

    public function document(TransferBooking $transferBooking, string $type): StreamedResponse
    {
        return $this->documents->response($transferBooking, $type);
    }
}
