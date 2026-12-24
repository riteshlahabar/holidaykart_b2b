<?php

namespace Modules\Transfer\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Modules\Booking\Services\TicketPdf;
use Modules\Booking\Support\Panel\TransferPanelBooking;
use Modules\Transfer\Actions\CreateTransferBooking;
use Modules\Transfer\Http\Requests\StoreTransferBookingRequest;
use Modules\Transfer\Repositories\TransferBookingRepository;
use Modules\Transfer\Repositories\TransferRouteRepository;
use Modules\Transfer\Services\TransferBookPage;

class TransferController extends Controller
{
    private const SUBMITTED = 'Transfer booking saved.';

    public function __construct(private readonly TransferBookingRepository $bookings) {}

    public function index(Request $request, TransferRouteRepository $routes): View
    {
        $keyword = $request->query('keyword');
        $keyword = is_string($keyword) ? trim($keyword) : '';

        return view('frontend.transfer-list', ['routes' => $routes->search($keyword), 'keyword' => $keyword]);
    }

    public function book(Request $request, TransferBookPage $page): View
    {
        $oldDate = $request->old('travel_date');
        $view = $request->ajax() || $request->boolean('modal') ? 'frontend.partials.transfer-book-modal-content' : 'frontend.transfer';

        return view($view, $page->data($request->query(), is_string($oldDate) ? $oldDate : null));
    }

    public function store(StoreTransferBookingRequest $request, CreateTransferBooking $action): JsonResponse|RedirectResponse
    {
        $booking = $action->execute($request->transferRoute(), $request->validated(), $request->file('air_ticket'));
        $successUrl = route('transfer.success', $booking->booking_ref);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'redirect' => $successUrl, 'message' => self::SUBMITTED]);
        }

        return redirect()->to($successUrl)->with('success', self::SUBMITTED);
    }

    public function success(Request $request, string $ref): View
    {
        $booking = $this->bookings->findForVendor($ref, $request->user('agent')->id);

        return view('frontend.transfer-success', ['booking' => $booking, 'result' => new TransferPanelBooking($booking)]);
    }

    public function transferPdf(Request $request, string $booking_ref, TicketPdf $tickets): Response
    {
        $booking = $this->bookings->findForVendor($booking_ref, $request->user('agent')->id);

        return $tickets->transfer($booking)->stream($booking->booking_ref.'.pdf');
    }
}
