<?php

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PaymentSession;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Payment\Actions\StartBookingPayment;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Support\PaymentRejected;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly StartBookingPayment $start,
        private readonly PaymentGateway $gateway,
    ) {}

    public function payBooking(Request $request, string $bookingId): RedirectResponse
    {
        return $this->openPayment(fn () => $this->start->forPackage($request->user('agent')->id, $bookingId));
    }

    public function payTransfer(Request $request, string $bookingRef): RedirectResponse
    {
        return $this->openPayment(fn () => $this->start->forTransfer($request->user('agent')->id, $bookingRef));
    }

    /** @param  Closure(): ?PaymentSession  $start */
    private function openPayment(Closure $start): RedirectResponse
    {
        if (! $this->gateway->isEnabled()) {
            return redirect()->route('agent.bookings.index')->with('error', 'Online payment is not available right now.');
        }

        try {
            $session = $start();
        } catch (PaymentRejected $e) {
            return redirect()->route('agent.bookings.index')->with('error', $e->getMessage());
        }

        return $session
            ? redirect()->route('payment.razorpay.show', ['uuid' => $session->uuid])
            : redirect()->route('agent.bookings.index')->with('success', 'This booking is already paid.');
    }
}
