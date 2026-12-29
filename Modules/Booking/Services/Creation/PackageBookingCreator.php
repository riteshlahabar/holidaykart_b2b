<?php

namespace Modules\Booking\Services\Creation;

use App\Models\Booking;
use App\Models\TravelPackage;
use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Repositories\Contracts\PackageRepositoryInterface;
use App\Support\CurrencyFormatter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Notifications\PackageBookingNotifier;
use Modules\Booking\Services\Pricing\PackageQuoter;
use Modules\Booking\Services\Pricing\PriceChangeAmount;
use Modules\Shared\Currency\CurrencyConverter;

/** Saves a package, activity or custom package booking and tells the customer about it. */
final class PackageBookingCreator
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly PackageRepositoryInterface $packages,
        private readonly PackageQuoter $quoter,
        private readonly PriceChangeAmount $priceChange,
        private readonly CurrencyConverter $currency,
        private readonly ActivityOffer $offer,
        private readonly ActivityBookingRules $rules,
        private readonly BookingMetaBuilder $meta,
        private readonly BookingOwner $owner,
        private readonly PackageBookingNotifier $notifier,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): Booking
    {
        unset($data['points_earned'], $data['points_redeemed']);

        $package = $this->packages->find($data['package_id']);
        $package->loadMissing(['tradingCountry', 'taxes']);

        $amounts = empty($data['is_custom'])
            ? $this->catalogAmounts($package, $data)
            : $this->customAmounts($data);

        $booking = $this->bookings->create($this->owner->assign(array_merge(Arr::except($data, 'locked_quote'), $amounts, [
            'booking_status' => $data['booking_status'] ?? 'Pending',
            'payment_status' => $data['payment_status'] ?? 'Pending',
        ])));

        // A checkout can still roll back here; the customer must not hear about a booking that was not saved.
        DB::afterCommit(fn () => $this->notifier->send($booking, $package, (int) $data['persons'], $amounts['total_amount'], $amounts['activity_meta']));

        return $booking;
    }

    /** @return array<string, mixed> */
    private function catalogAmounts(TravelPackage $package, array $data): array
    {
        // Set by the cart checkout only. Other callers must never take this key from a form.
        $quote = $data['locked_quote'] ?? null;
        if ($quote === null) {
            $data = $this->offer->accept($package, $data);
            $this->rules->check($package, $data);
            $quote = $this->quoter->quote($package, $data);
            $this->assertPriced((float) $quote['total_price']);
            $quote['price_change'] = $this->priceChange->of($package, $data, $quote);
        }
        $displayCode = CurrencyFormatter::displayCode($data['display_currency_code'] ?? null);
        $baseCode = $package->currencyCode();
        // Only used to show the price in another currency later, so a missing rate does not stop the booking.
        $exchangeRate = $quote['exchange_rate'] ?? $this->currency->rateForDisplay($baseCode, $displayCode ?? $baseCode);

        return [
            'subtotal_amount' => (float) $quote['subtotal'],
            'tax_amount' => (float) $quote['tax_amount'],
            'tax_breakdown' => $quote['tax_breakdown'],
            'total_amount' => $this->afterCoupon((float) $quote['total_price'], $data),
            'display_currency_code' => $displayCode,
            'base_price' => $package->base_price,
            'admin_commission' => $package->admin_commission,
            'discount' => $package->discount,
            // Empty for a payment page that was opened before this amount was saved.
            'b2b_price_change' => $quote['price_change'] ?? null,
            'activity_meta' => $this->meta->build($package, $data, (float) $quote['unit_price'], $exchangeRate),
        ];
    }

    /** The custom package builder has already priced the trip on the server. */
    private function customAmounts(array $data): array
    {
        $price = (float) ($data['custom_price'] ?? 0);
        $this->assertPriced($price);
        $meta = is_array($data['activity_meta'] ?? null) ? $data['activity_meta'] : [];

        return [
            'subtotal_amount' => $price,
            'tax_amount' => 0.0,
            'tax_breakdown' => [],
            'total_amount' => $this->afterCoupon($price, $data),
            'base_price' => $price,
            'admin_commission' => 0.0,
            'discount' => (float) ($data['coupon_discount'] ?? 0),
            'b2b_price_change' => 0.0,
            'activity_meta' => $this->meta->withGuests($meta, $data),
        ];
    }

    /** Nothing is free here: no price means the catalog is incomplete. */
    private function assertPriced(float $total): void
    {
        if ($total <= 0) {
            throw ValidationException::withMessages(['package_id' => 'This trip has no price, so it cannot be booked online. Please contact us.']);
        }
    }

    private function afterCoupon(float $total, array $data): float
    {
        return max(0.0, $total - (float) ($data['coupon_discount'] ?? 0));
    }
}
