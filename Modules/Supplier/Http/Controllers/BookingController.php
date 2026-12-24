<?php

namespace Modules\Supplier\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Supplier\Actions\AnswerBooking;
use Modules\Supplier\Repositories\SupplierBookingRepository;

class BookingController extends Controller
{
    private const PER_PAGE = 15;

    private const PER_PAGE_BOTH = 10;

    public function __construct(
        private readonly SupplierBookingRepository $bookings,
        private readonly AnswerBooking $answer,
    ) {}

    public function index(Request $request): View
    {
        $supplier = $this->supplier($request);

        if ($supplier->vendor_type === 'both') {
            return view('vendor.bookings_both', [
                'transferBookings' => $this->bookings->transfers($supplier, self::PER_PAGE_BOTH, 'transfers'),
                'packageBookings' => $this->bookings->packages($supplier, self::PER_PAGE_BOTH, 'activities'),
            ]);
        }

        return $supplier->handlesPackage()
            ? view('vendor.bookings_package', ['bookings' => $this->bookings->packages($supplier, self::PER_PAGE)])
            : view('vendor.bookings', ['bookings' => $this->bookings->transfers($supplier, self::PER_PAGE)]);
    }

    public function accept(Request $request, string $booking): RedirectResponse
    {
        return $this->accepted($this->answer->transfer($this->supplier($request), (int) $booking, accept: true));
    }

    public function reject(Request $request, string $booking): RedirectResponse
    {
        return $this->rejected($this->answer->transfer($this->supplier($request), (int) $booking, accept: false));
    }

    public function acceptPackage(Request $request, string $booking): RedirectResponse
    {
        return $this->accepted($this->answer->package($this->supplier($request), (int) $booking, accept: true));
    }

    public function rejectPackage(Request $request, string $booking): RedirectResponse
    {
        return $this->rejected($this->answer->package($this->supplier($request), (int) $booking, accept: false));
    }

    private function accepted(bool $done): RedirectResponse
    {
        return $done
            ? back()->with('success', 'Booking accepted successfully.')
            : back()->with('error', 'Booking cannot be accepted in its current state.');
    }

    private function rejected(bool $done): RedirectResponse
    {
        return $done
            ? back()->with('success', 'Booking assignment rejected successfully.')
            : back()->with('error', 'Booking cannot be rejected in its current state.');
    }

    private function supplier(Request $request): Vendor
    {
        return $request->user('vendor');
    }
}
