<?php

namespace Tests\Feature\BookingCore\Currency;

use App\Models\Booking;
use App\Models\Coupon;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TravelPackage;
use App\Support\CurrencyFormatter;
use App\Support\ExchangeRateService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Shared\Currency\ManualRates;
use Modules\Shared\Currency\RateUnavailable;
use Tests\Feature\Cart\CartTestCase;
use Tests\Feature\Payment\FakeRazorpayGateway;

class CheckoutCurrencyTest extends CartTestCase
{
    use RunsFrontendScripts;

    private FakeRazorpayGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::put('hk_exchange_rates_usd', ['USD' => 1, 'INR' => 80, 'THB' => 40, 'SGD' => 1.25]);
        Setting::set('razorpay_enabled', '1');
        Setting::set('razorpay_test_key', 'rzp_test_key');
        Setting::set('razorpay_test_secret', 'test-secret');
        $this->gateway = new FakeRazorpayGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
        $this->actingAsAgent();
    }

    public function test_mixed_cart_converts_each_line_from_its_own_currency(): void
    {
        // 2000 THB = 4000 INR and 2000 SGD = 128000 INR; 10% off.
        $session = $this->checkout(['THB', 'SGD'], $this->coupon()->code);

        $this->assertSame(11880000, $session->amountInPaise());
        $this->assertChargeEqualsBookings($session);
    }

    public function test_flat_coupon_is_in_inr_for_every_cart(): void
    {
        $this->coupon(['code' => 'FLAT', 'type' => 'flat', 'value' => 5000]);

        // Uses up the whole THB line (4000 INR) and 1000 INR of the SGD line (15.63 SGD after rounding to cents).
        $session = $this->checkout(['THB', 'SGD'], 'FLAT');

        $this->assertSame(12699968, $session->amountInPaise());
        $this->assertSame([2000.0, 15.63], array_map(fn ($line) => (float) $line['data']['coupon_discount'], $session->cart_payload['items']));
        $this->assertChargeEqualsBookings($session);
    }

    public function test_coupon_minimum_is_compared_in_inr(): void
    {
        $this->coupon(['code' => 'MIN4000', 'min_order_amount' => 4000]);
        $this->coupon(['code' => 'MIN4001', 'min_order_amount' => 4001]);

        $this->checkout(['THB'], 'MIN4001', fails: true);
        $this->assertSame(0, PaymentSession::count());

        $this->assertSame(360000, $this->checkout(['THB'], 'MIN4000')->amountInPaise());
    }

    public function test_paise_are_rounded_once_and_never_cut_off(): void
    {
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '1.0057']);

        // 2000 x 1.0057 = 2011.40, which is 201139.99... as a float product.
        $this->assertSame(201140, $this->checkout(['THB'])->amountInPaise());
        $this->assertSame(1, (new PaymentSession(['amount' => 0.01]))->amountInPaise());
        $this->assertSame(1999, (new PaymentSession(['amount' => 19.99]))->amountInPaise());
        $this->assertSame(115, (new PaymentSession(['amount' => 1.15]))->amountInPaise());
    }

    public function test_paid_booking_keeps_the_price_and_rate_that_were_charged(): void
    {
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '2.6537']);
        $session = $this->checkout(['THB']);
        $this->assertSame(530740, $session->amountInPaise());

        // Admin changes the rate and the price while the customer is paying.
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '3.1000']);
        TravelPackage::query()->get()->each->update(['sic_routes' => [['title' => 'Pattaya', 'from' => 'Hotel', 'to' => 'Pier', 'price' => 9000, 'spots' => []]]]);
        $this->app->forgetScopedInstances();
        $this->pay($session);

        $booking = Booking::sole();
        $this->assertEquals(2000, $booking->total_amount);
        $this->assertSame(2.6537, $booking->activity_meta['exchange_rate']);
        $this->assertSame('₹ 5,307.40', CurrencyFormatter::formatForBooking($booking, $booking->total_amount));
    }

    public function test_without_a_rate_nothing_is_created_and_the_message_is_shown(): void
    {
        $id = $this->addActivity($this->activityIn('THB'));
        $this->coupon(['code' => 'FLAT', 'type' => 'flat', 'value' => 100]);
        Cache::flush();
        $this->app->forgetScopedInstances();

        $this->from(route('cart'))->post(route('cart.checkout'), $this->checkoutForm([$id]))
            ->assertRedirect(route('cart'))->assertSessionHasErrors(['payment' => RateUnavailable::MESSAGE]);
        $this->postJson(route('cart.validate-coupon'), ['code' => 'FLAT'])->assertStatus(503)->assertJson(['success' => false, 'message' => RateUnavailable::MESSAGE]);

        $this->assertSame(0, PaymentSession::count() + Booking::count() + TransferBooking::count());
        $this->assertSame([], Storage::disk('local')->allFiles('documents'));
        $this->assertCount(1, session('cart'));
    }

    public function test_pay_now_stops_without_a_rate(): void
    {
        TransferBooking::create([
            'b2b_vendor_id' => auth('agent')->id(), 'booking_ref' => 'TRF-RATE0001', 'travel_date' => '2027-01-15', 'passengers' => 1, 'quoted_price' => 1000,
            'source_currency_code' => 'THB', 'customer_name' => 'Asha', 'customer_email' => 'asha@example.test', 'customer_phone' => '9812345678', 'status' => 'pending',
        ]);
        Cache::flush();

        $this->get(route('agent.pay.transfer', 'TRF-RATE0001'))->assertRedirect()->assertSessionHasErrors('payment');
        $this->assertSame(0, PaymentSession::count());
    }

    public function test_custom_trip_is_shown_in_its_own_currency(): void
    {
        $booking = new Booking(['activity_meta' => ['is_custom' => true, 'currency_code' => 'SGD']]);
        $booking->setRelation('package', $this->activityIn('THB'));

        $this->assertSame('S$ 100', CurrencyFormatter::formatForBooking($booking, 100));
    }

    public function test_cart_page_shows_one_inr_total_for_a_mixed_cart_and_charges_exactly_that(): void
    {
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '2.6537', 'SGD' => '64.1239']);
        $ids = [$this->addActivity($this->activityIn('THB')), $this->addActivity($this->activityIn('SGD'))];

        $page = $this->get(route('cart'))->assertOk()->assertSee('Grand Total (INR)');
        $summary = $page->viewData('summary');

        $this->assertSame([true, 'INR', 133555.2], [$summary['is_mixed'], $summary['currency_code'], $summary['total']]);
        $page->assertSee('₹ 133,555.20');

        $this->post(route('cart.checkout'), $this->checkoutForm($ids))->assertSessionHasNoErrors();
        $this->assertSame(13355520, PaymentSession::sole()->amountInPaise());
    }

    public function test_cart_page_keeps_one_currency_native_and_explains_a_missing_rate(): void
    {
        $this->addActivity($this->activityIn('THB'));
        $this->assertSame(['THB', 2000.0, 4000.0], $this->summary(['currency_code', 'total', 'charge_inr']));

        Cache::flush();
        $this->app->forgetScopedInstances();
        $this->assertSame(['THB', 2000.0, null], $this->summary(['currency_code', 'total', 'charge_inr']));
        $this->get(route('cart'))->assertSee('You cannot check out until then.');

        $this->addActivity($this->activityIn('SGD'));
        $this->assertSame(['INR', null, null], $this->summary(['currency_code', 'total', 'charge_inr']));
    }

    public function test_total_in_the_browser_equals_the_charge_with_every_kind_of_coupon(): void
    {
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '2.6537', 'SGD' => '64.1239']);
        $this->coupon(['code' => 'PART', 'value' => 12.35]);
        $this->coupon(['code' => 'FLAT', 'type' => 'flat', 'value' => 5777]);
        $this->coupon(['code' => 'SMALL', 'type' => 'flat', 'value' => 99.99]);

        foreach ([['THB', 'SGD'], ['SGD', 'THB'], ['THB', 'INR', 'SGD'], ['SGD']] as $currencies) {
            foreach ([null, 'PART', 'FLAT', 'SMALL'] as $code) {
                $charged = $this->checkout($currencies, $code)->amountInPaise();
                $coupon = $code ? Coupon::findByCode($code) : null;

                $shown = $this->runScripts(['cart-total.js'], 'const rate = (a, b) => a === b ? 1 : input.rates[b] / input.rates[a]; return HkCartTotal.payable(input.items, input.coupon, "INR", rate);', [
                    'items' => array_map(fn (string $currency) => ['total' => 2000, 'currency' => $currency], $currencies),
                    'coupon' => $coupon ? ['type' => $coupon->type, 'value' => (float) $coupon->value] : null,
                    'rates' => ExchangeRateService::ratesForBrowser(),
                ]);

                $this->assertSame($charged, (int) round($shown['total'] * 100), implode('+', $currencies).' '.$code);
            }
        }
    }

    public function test_browser_gives_no_total_without_a_rate(): void
    {
        $result = $this->runScripts(['cart-total.js'], 'const rate = (a, b) => a === b ? 1 : null; return [
            HkCartTotal.targetCurrency(["THB", "SGD"], "THB", rate), HkCartTotal.targetCurrency(["THB"], "INR", rate),
            HkCartTotal.payable([{total: 5, currency: "THB"}, {total: 5, currency: "SGD"}], null, "INR", rate),
        ];');

        $this->assertSame(['INR', 'THB', null], $result);
    }

    public function test_currency_switcher_uses_the_server_rates_and_keeps_a_price_without_a_rate(): void
    {
        Cache::flush();
        Setting::set(ManualRates::SETTING_KEY, ['THB' => '2.6500']);
        $this->app->forgetScopedInstances();
        $this->get(route('cart'))->assertSee('window.HK_RATES = {"INR":1,"THB":0.377', false)->assertDontSee('er-api');

        $code = 'const price = (code) => { const a = {"data-hk-price": "1000", "data-hk-currency": code, "data-hk-original-display": code + " 1,000"};
                return {textContent: code + " 1,000", getAttribute: (k) => a[k] ?? null, setAttribute: (k, v) => { a[k] = v; }, classList: {add() {}, remove() {}}}; };
            const all = [price("THB"), price("SGD")];
            global.localStorage = {getItem: () => null, setItem() {}};
            global.document = {readyState: "complete", getElementById: () => null, querySelector: () => null, addEventListener() {}, querySelectorAll: (s) => s.includes("data-hk") ? all : []};
            window.HK_RATES = input.rates;'
            .file_get_contents(public_path('assets/js/hk-currency-switcher.js'))
            .'const first = all.map((p) => p.textContent); const mixed = hkCurrency.getActive(); all.pop();
            return [first, mixed, hkCurrency.getActive(), String(hkCurrency.convert(5, "SGD", "INR"))];';

        $this->assertSame([['₹ 2,650', 'SGD 1,000'], 'ORIGINAL', 'INR', 'NaN'], $this->runScripts([], $code, ['rates' => ExchangeRateService::ratesForBrowser()]));
    }

    private function summary(array $keys): array
    {
        $summary = $this->get(route('cart'))->assertOk()->viewData('summary');

        return array_map(fn (string $key) => $summary[$key], $keys);
    }

    /** @param list<string> $currencies one activity of 2000 per currency */
    private function checkout(array $currencies, ?string $coupon = null, bool $fails = false): ?PaymentSession
    {
        session()->forget('cart');
        $ids = array_map(fn (string $code) => $this->addActivity($this->activityIn($code)), $currencies);
        $response = $this->post(route('cart.checkout'), $this->checkoutForm($ids, ['coupon_code' => $coupon, 'display_currency_code' => 'INR']));

        if ($fails) {
            $response->assertSessionHasErrors('coupon_code');

            return null;
        }
        $response->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::latest('id')->first();
    }

    private function activityIn(string $code): TravelPackage
    {
        $country = TradingCountry::firstOrCreate(['currency_code' => $code], ['name' => $code, 'code' => substr($code, 0, 2), 'currency_symbol' => $code, 'is_active' => true]);

        return $this->activity(['trading_country_id' => $country->id]);
    }

    private function pay(PaymentSession $session): void
    {
        $this->postJson(route('payment.razorpay.create-order'), ['payment_session_uuid' => $session->uuid])->assertOk();
        $order = $session->fresh()->razorpay_order_id;
        $this->gateway->payment = ['status' => 'captured', 'amount' => $session->amountInPaise(), 'order_id' => $order];

        $this->get(route('payment.razorpay.verify', [
            'payment_session_uuid' => $session->uuid, 'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => $order,
            'razorpay_signature' => hash_hmac('sha256', $order.'|pay_1', 'test-secret'),
        ]))->assertOk();
    }

    private function assertChargeEqualsBookings(PaymentSession $session): void
    {
        $this->pay($session);

        $paise = Booking::all()->sum(fn (Booking $b) => (int) round($b->total_amount * $b->activity_meta['exchange_rate'] * 100));
        $this->assertSame($session->amountInPaise(), $paise);
        $this->assertSame($session->amountInPaise(), $this->gateway->lastAmountPaise);
    }
}
