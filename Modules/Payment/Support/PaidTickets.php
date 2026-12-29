<?php

namespace Modules\Payment\Support;

use App\Models\PaymentSession;
use Modules\Booking\Support\VoucherLinks;

/** PDF links for the bookings that a payment settled. */
final class PaidTickets
{
    /** @return list<array{ref: string, url: string, voucher: ?string}> */
    public static function of(PaymentSession $session): array
    {
        $payload = $session->cart_payload ?? [];

        if (! empty($payload['refund_due'])) {
            return [];
        }

        $bookings = $session->isForCart()
            ? ($payload['created_bookings'] ?? [])
            : [['type' => $session->type, 'ref' => $payload['ref'] ?? null]];

        $vouchers = VoucherLinks::for(array_column($bookings, 'ref'));

        return array_map(fn (array $booking): array => [
            'ref' => $booking['ref'],
            'url' => route($booking['type'] === 'transfer' ? 'transfer.pdf' : 'booking.pdf', $booking['ref']),
            'voucher' => $vouchers[$booking['ref']] ?? null,
        ], array_values(array_filter($bookings, fn (array $booking): bool => ! empty($booking['ref']))));
    }
}
