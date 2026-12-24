<?php

namespace Modules\Payment\Actions;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\TransferBooking;
use App\Support\CurrencyFormatter;
use Modules\Payment\Repositories\PayableBookingRepository;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Services\InrConverter;
use Modules\Payment\Support\BookingPaymentState;
use Modules\Payment\Support\PaymentRejected;
use Modules\Payment\Support\VendorCharge;

/** "Pay now" for a booking that was made without payment. */
class StartBookingPayment
{
    public function __construct(
        private readonly PayableBookingRepository $bookings,
        private readonly PaymentSessionRepository $sessions,
        private readonly InrConverter $inr,
    ) {}

    /** Returns null when the booking is already paid. */
    public function forPackage(int $vendorId, string $bookingId): ?PaymentSession
    {
        $booking = $this->bookings->packageForVendor($bookingId, $vendorId);
        $currency = CurrencyFormatter::codeForBooking($booking);

        return $this->start($vendorId, $booking, 'booking_id', [
            'type' => PaymentSession::TYPE_BOOKING,
            'booking_id' => $booking->id,
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->email,
            'customer_phone' => $booking->phone,
            'cart_payload' => [
                'title' => $booking->package?->title ?? 'Package booking',
                'ref' => $booking->booking_id,
                'base_currency' => $currency,
                'base_amount' => (float) $booking->total_amount,
            ],
        ]);
    }

    /** Returns null when the booking is already paid. */
    public function forTransfer(int $vendorId, string $bookingRef): ?PaymentSession
    {
        $booking = $this->bookings->transferForVendor($bookingRef, $vendorId);

        return $this->start($vendorId, $booking, 'transfer_booking_id', [
            'type' => PaymentSession::TYPE_TRANSFER,
            'transfer_booking_id' => $booking->id,
            'customer_name' => $booking->customer_name,
            'customer_email' => $booking->customer_email,
            'customer_phone' => $booking->customer_phone,
            'cart_payload' => [
                'title' => $booking->transferRoute?->title ?? 'Transfer booking',
                'ref' => $booking->booking_ref,
                'base_currency' => $booking->currencyCode(),
                'base_amount' => (float) $booking->quoted_price,
            ],
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function start(int $vendorId, Booking|TransferBooking $booking, string $column, array $attributes): ?PaymentSession
    {
        if (BookingPaymentState::isPaid($booking)) {
            return null;
        }

        if (BookingPaymentState::isCancelled($booking)) {
            throw new PaymentRejected('This booking is cancelled, so it cannot be paid.');
        }

        $price = $this->inr->forBooking($booking, $attributes['cart_payload']['base_amount'], $attributes['cart_payload']['base_currency']);
        $charge = VendorCharge::of($price, $booking->b2b_discount_percent);
        $attributes['cart_payload'] += $charge->toPayload();

        if ($charge->payable < 1) {
            throw new PaymentRejected('Nothing to pay for this booking.');
        }

        // Reusing the open session stops one booking from being paid twice in two tabs.
        return $this->sessions->pendingForBooking($vendorId, $column, $attributes[$column], $charge->payable)
            ?? $this->sessions->create($vendorId, $attributes + ['amount' => $charge->payable]);
    }
}
