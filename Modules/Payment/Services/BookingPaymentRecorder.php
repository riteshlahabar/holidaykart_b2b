<?php

namespace Modules\Payment\Services;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\TransferBooking;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Repositories\PayableBookingRepository;
use Modules\Payment\Support\BookingPaymentState;
use Throwable;

/** Marks an existing booking as paid. Runs inside the caller's transaction. */
class BookingPaymentRecorder
{
    public function __construct(
        private readonly PayableBookingRepository $bookings,
        private readonly BookingService $bookingService,
    ) {}

    public function markPackagePaid(PaymentSession $session): void
    {
        $booking = $this->bookings->lockPackage($session->booking_id, $session->b2b_vendor_id);

        $this->markPaid($session, $booking, ['booking_status' => 'Confirmed'], fn () => $this->notifyPackage($booking->refresh()));
    }

    public function markTransferPaid(PaymentSession $session): void
    {
        $booking = $this->bookings->lockTransfer($session->transfer_booking_id, $session->b2b_vendor_id);

        $this->markPaid($session, $booking, ['status' => 'confirmed'], fn () => $this->notifyTransfer($booking->refresh()));
    }

    /** @param  array<string, string>  $confirmed  status column of this kind of booking */
    private function markPaid(PaymentSession $session, Booking|TransferBooking $booking, array $confirmed, callable $notify): void
    {
        if (BookingPaymentState::isPaid($booking)) {
            Log::warning('Booking was already paid when a second payment arrived', ['session' => $session->uuid]);

            return;
        }

        // Paid on a page that was open before the cancellation. The trip stays cancelled and the money goes back.
        if (BookingPaymentState::isCancelled($booking)) {
            $booking->update($this->paymentColumns($session));
            $session->cart_payload = ['refund_due' => true] + ($session->cart_payload ?? []);
            Log::warning('Payment received for a cancelled booking. A refund is due.', [
                'session' => $session->uuid, 'type' => $session->type, 'booking' => $booking->id,
            ]);

            return;
        }

        $booking->update($confirmed + $this->paymentColumns($session));

        // Also for a booking that was confirmed before: only now does the customer get the PDF.
        $this->notifyAfterCommit($notify);
    }

    /** @return array<string, mixed> */
    private function paymentColumns(PaymentSession $session): array
    {
        return [
            'payment_status' => 'Paid',
            'payment_method' => 'razor_pay',
            'payment_transaction_id' => $session->razorpay_payment_id,
            'payment_session_id' => $session->id,
        ];
    }

    /** A failed message must not undo or hide a successful payment. */
    private function notifyAfterCommit(callable $notify): void
    {
        DB::afterCommit(function () use ($notify) {
            try {
                $notify();
            } catch (Throwable $e) {
                Log::error('Paid booking confirmation could not be sent', ['error' => $e::class]);
            }
        });
    }

    private function notifyPackage(Booking $booking): void
    {
        if (! $booking->package) {
            return;
        }

        $this->bookingService->deliverBookingNotifications(
            $booking,
            $booking->package,
            (int) $booking->persons,
            (float) $booking->total_amount,
            is_array($booking->activity_meta) ? $booking->activity_meta : [],
        );
    }

    private function notifyTransfer(TransferBooking $booking): void
    {
        TransferBookingService::deliverBookingNotifications($booking->loadMissing('transferRoute.tradingCountry'));
    }
}
