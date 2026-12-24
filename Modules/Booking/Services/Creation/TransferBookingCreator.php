<?php

namespace Modules\Booking\Services\Creation;

use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Support\CurrencyFormatter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Booking\Services\Notifications\TransferBookingNotifier;
use Modules\Booking\Services\Pricing\TransferQuoter;
use Modules\Booking\Support\CustomerDocuments;
use Modules\Shared\Currency\CurrencyConverter;
use Modules\Transfer\Repositories\TransferBookingRepository;

/** Saves a transfer booking and tells the customer about it. Amounts come from server-side callers only. */
final class TransferBookingCreator
{
    public function __construct(
        private readonly TransferBookingRepository $bookings,
        private readonly TransferQuoter $quoter,
        private readonly CustomerDocuments $documents,
        private readonly BookingOwner $owner,
        private readonly CurrencyConverter $currency,
        private readonly TransferBookingNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, ?UploadedFile $airTicket = null, string $defaultStatus = 'pending'): TransferBooking
    {
        unset($data['points_earned'], $data['points_redeemed']);

        $route = empty($data['transfer_route_id']) ? null : TransferRoute::with('tradingCountry')->find($data['transfer_route_id']);

        $data = $this->withEndpoints($data, $route);
        $data = $this->withVehicleMix($data);
        $data = $this->withRouteSnapshot($data, $route);
        $data = $this->withAmounts($data, $route);

        if ($airTicket) {
            $data['air_ticket'] = $this->documents->store($airTicket, 'transfer-tickets');
        }

        $data['booking_ref'] ??= 'TRF-'.strtoupper(Str::random(8));
        $data['status'] ??= $defaultStatus;
        $data['payment_status'] ??= 'Pending';
        $data['display_currency_code'] = CurrencyFormatter::displayCode($data['display_currency_code'] ?? null);
        // A cart checkout passes the rate it charged with.
        $data['exchange_rate'] ??= $this->currency->rateForDisplay($data['source_currency_code'], $data['display_currency_code'] ?? $data['source_currency_code']);

        $booking = $this->bookings->create($this->owner->assign($data));

        // A checkout can still roll back here; the customer must not hear about a booking that was not saved.
        DB::afterCommit(fn () => $this->notifier->send($booking->fresh(['transferRoute.tradingCountry']), $route?->title));

        return $booking;
    }

    private function withEndpoints(array $data, ?TransferRoute $route): array
    {
        foreach (['pickup', 'dropoff'] as $end) {
            if ($route && empty($data["{$end}_spot_id"]) && trim((string) ($data["{$end}_custom"] ?? '')) === '') {
                $data["{$end}_spot_id"] = $route->{"{$end}_spot_id"};
            }
        }

        return $data;
    }

    private function withVehicleMix(array $data): array
    {
        if (! empty($data['vehicle_id']) && empty($data['vehicle_selection'])) {
            $vehicle = TransferVehicle::find($data['vehicle_id']);
            if ($vehicle) {
                $data['vehicle_selection'] = [$vehicle->vehicle_type ?? 'other' => 1];
            }
        }

        return $data;
    }

    private function withRouteSnapshot(array $data, ?TransferRoute $route): array
    {
        if ($route === null) {
            return ['source_currency_code' => $data['source_currency_code'] ?? 'THB', 'source_currency_symbol' => $data['source_currency_symbol'] ?? '฿'] + $data;
        }

        if (empty($data['quoted_price']) && ! isset($data['subtotal_amount'])) {
            $data['quoted_price'] = $route->price;
        }

        return [
            'base_price' => $route->base_price,
            'admin_commission' => $route->admin_commission,
            'discount' => $route->discount,
            'source_currency_code' => $route->currencyCode(),
            'source_currency_symbol' => $route->currencySymbol(),
        ] + $data;
    }

    private function withAmounts(array $data, ?TransferRoute $route): array
    {
        if (! isset($data['subtotal_amount'])) {
            $quote = $this->quoter->fromSubtotal($route, (float) ($data['quoted_price'] ?? 0), $data['billing_state'] ?? null);
            $data['subtotal_amount'] = $quote['subtotal'];
            $data['tax_amount'] = $quote['tax_amount'];
            $data['tax_breakdown'] = $quote['tax_breakdown'];
            $data['quoted_price'] = $quote['total_price'];
        }

        if (isset($data['quoted_price'])) {
            $data['quoted_price'] = max(0.0, (float) $data['quoted_price'] - (float) ($data['coupon_discount'] ?? 0));
        }

        return $data;
    }
}
