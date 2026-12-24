<?php

namespace Modules\Booking\Services\Cart;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;
use Modules\Payment\Services\CouponLimits;
use Modules\Payment\Services\InrConverter;
use Modules\Shared\Currency\CurrencyConverter;
use Modules\Shared\Currency\RateUnavailable;
use Modules\Vendor\Models\B2bVendor;

/** Checks a coupon against the cart total and works out the discount. */
class CartCoupon
{
    public function __construct(
        private readonly CurrencyConverter $converter,
        private readonly InrConverter $inr,
        private readonly CouponLimits $limits,
    ) {}

    /** Currency in which the discount of a cart is worked out; a cart can hold items in several currencies. */
    public static function currencyOf(array $items): string
    {
        return strtoupper((string) ($items[0]['currency_code'] ?? '')) ?: 'INR';
    }

    /**
     * The discount is in "currency"; order_total is in INR, like the minimum order amount of a coupon.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{coupon: Coupon, discount: float, order_total: float, currency: string}
     *
     * @throws ValidationException
     * @throws RateUnavailable
     */
    public function apply(string $code, array $items, B2bVendor $vendor): array
    {
        $currency = self::currencyOf($items);
        $total = $this->total($items, fn (float $amount, string $from) => $this->converter->convert($amount, $from, $currency));

        if ($total <= 0) {
            $this->fail('Your cart is empty.');
        }

        $coupon = Coupon::findByCode($code) ?? $this->fail('Invalid coupon code.');
        $totalInr = $this->total($items, $this->inr->convert(...));
        $this->assertUsable($coupon, $totalInr, $vendor);

        return [
            'coupon' => $coupon,
            'discount' => $coupon->calculateDiscount($total, $currency),
            'order_total' => $totalInr,
            'currency' => $currency,
        ];
    }

    /** Call inside the booking transaction, so two checkouts at once cannot both take the last use. */
    public function lock(int $couponId, float $orderTotalInr, B2bVendor $vendor): void
    {
        $coupon = $this->limits->lock($couponId) ?? $this->fail('Invalid coupon code.');
        $this->assertUsable($coupon, $orderTotalInr, $vendor);
    }

    /**
     * Each item is converted from its own currency before adding.
     *
     * @param  callable(float, string): float  $convert
     */
    private function total(array $items, callable $convert): float
    {
        return round(array_sum(array_map(
            fn (array $item) => $convert((float) ($item['total_price'] ?? 0), (string) ($item['currency_code'] ?? 'INR')),
            $items,
        )), 2);
    }

    private function assertUsable(Coupon $coupon, float $totalInr, B2bVendor $vendor): void
    {
        $error = $this->limits->error($coupon, $totalInr, $vendor);

        if ($error !== null) {
            $this->fail($error);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['coupon_code' => $message]);
    }
}
