<?php

namespace Modules\Payment\Support;

use App\Models\PaymentSession;

/** PDF links for the bookings that a payment settled. */
final class PaidTickets
{
    /** @return list<array{ref: string, url: string}> */
    public static function of(PaymentSession $session): array
    {
        $payload = $session->cart_payload ?? [];

        if (! empty($payload['refund_due'])) {
            return [];
        }

        $bookings = $session->isForCart()
            ? ($payload['created_bookings'] ?? [])
            : [['type' => $session->type, 'ref' => $payload['ref'] ?? null]];

        return array_map(fn (array $booking): array => [
            'ref' => $booking['ref'],
            'url' => route($booking['type'] === 'transfer' ? 'transfer.pdf' : 'booking.pdf', $booking['ref']),
        ], array_values(array_filter($bookings, fn (array $booking): bool => ! empty($booking['ref']))));
    }
}
