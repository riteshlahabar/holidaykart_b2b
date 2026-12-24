<?php

namespace Modules\Booking\Actions\Cart;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Booking\Services\Cart\CartCoupon;
use Modules\Booking\Services\Cart\CartPresenter;
use Modules\Booking\Services\Cart\CartPricing;
use Modules\Booking\Services\Cart\CartStore;
use Modules\Booking\Services\Cart\CheckoutContact;
use Modules\Booking\Services\Cart\CheckoutLines;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Contracts\StartsCartPayment;
use Modules\Payment\Support\VendorCharge;
use Modules\Vendor\Models\B2bVendor;
use Throwable;

class CheckoutCart
{
    private const MINIMUM_CHARGE_INR = 1;

    public function __construct(
        private readonly CartStore $cart,
        private readonly CartPresenter $presenter,
        private readonly CartPricing $pricing,
        private readonly CartCoupon $coupons,
        private readonly CheckoutLines $lines,
        private readonly CreateCartBookings $bookings,
        private readonly PaymentGateway $gateway,
        private readonly StartsCartPayment $payments,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated checkout form, including the uploaded files
     *
     * @throws ValidationException
     */
    public function handle(B2bVendor $vendor, array $input): CheckoutResult
    {
        $contact = CheckoutContact::main($input);
        $this->cart->rememberContact($contact);

        $items = $this->pricing->reprice($this->presenter->items(), $input['items']);
        $this->cart->replace($items);
        $this->assertPriced($items);

        $applied = empty($input['coupon_code']) ? null : $this->coupons->apply($input['coupon_code'], $items, $vendor);
        $coupon = $applied ? [
            'id' => $applied['coupon']->id,
            'discount' => $applied['discount'],
            'order_total' => $applied['order_total'],
        ] : null;

        try {
            $checkout = $this->lines->build($items, $input, $applied['coupon']->code ?? null, $coupon['discount'] ?? 0.0);

            $charge = VendorCharge::of($checkout['payable_inr'], $vendor->discount_percent);

            return $this->complete($vendor, $contact, $checkout['lines'], $charge, $coupon);
        } catch (Throwable $e) {
            $this->lines->discardDocuments();

            throw $e;
        }
    }

    /** An item without a price is a mistake in the catalog, not a free trip. */
    private function assertPriced(array $items): void
    {
        foreach ($items as $item) {
            if ((float) $item['total_price'] <= 0) {
                throw ValidationException::withMessages(['cart' => $item['title'].' has no price, so it cannot be booked online. Please remove it and contact us.']);
            }
        }
    }

    private function complete(B2bVendor $vendor, array $contact, array $lines, VendorCharge $charge, ?array $coupon): CheckoutResult
    {
        $online = $this->gateway->isEnabled();

        if ($online && $charge->payable >= self::MINIMUM_CHARGE_INR) {
            // The cart stays until the payment succeeds, so a cancelled payment can be tried again.
            $uuid = $this->payments->start($vendor->id, $charge, $contact, $lines, $coupon);

            return new CheckoutResult($contact['name'], $contact['email'], paymentUuid: $uuid);
        }

        // Nothing to pay is only right when a coupon covered the whole amount.
        if ($online && ($coupon['discount'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['cart' => 'This cart cannot be paid online. Please contact us.']);
        }

        $payment = $online ? ['payment_status' => 'Paid', 'payment_method' => 'points_or_zero'] : [];

        $created = DB::transaction(function () use ($vendor, $contact, $lines, $coupon, $payment) {
            if ($coupon) {
                $this->coupons->lock($coupon['id'], $coupon['order_total'], $vendor);
            }

            return $this->bookings->create($vendor->id, $lines, $coupon, $contact['email'], $payment);
        });

        $this->cart->clear();

        return new CheckoutResult($contact['name'], $contact['email'], createdBookings: $created, isPaid: $online);
    }
}
