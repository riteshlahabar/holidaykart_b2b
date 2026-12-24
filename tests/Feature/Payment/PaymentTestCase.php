<?php

namespace Tests\Feature\Payment;

use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TransferBooking;
use Illuminate\Testing\TestResponse;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Vendor\Models\B2bVendor;
use Tests\Feature\Cart\CartTestCase;

abstract class PaymentTestCase extends CartTestCase
{
    protected const SECRET = 'test-secret';

    protected FakeRazorpayGateway $gateway;

    protected B2bVendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('razorpay_enabled', '1');
        Setting::set('razorpay_test_key', 'rzp_test_key');
        Setting::set('razorpay_test_secret', self::SECRET);

        $this->gateway = new FakeRazorpayGateway;
        $this->app->instance(PaymentGateway::class, $this->gateway);
        $this->vendor = $this->actingAsAgent();
    }

    protected function checkout(array $overrides = [], bool $sameCart = false): PaymentSession
    {
        $id = $sameCart ? session('cart')[0]['id'] : $this->addTransfer($this->transferRoute());
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], $overrides))->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::latest('id')->first();
    }

    protected function createOrder(PaymentSession $session, array $extra = []): TestResponse
    {
        return $this->postJson(route('payment.razorpay.create-order'), $extra + ['payment_session_uuid' => $session->uuid]);
    }

    protected function pay(PaymentSession $session, int $paise = 160000, string $orderId = 'order_1', ?string $signature = null): TestResponse
    {
        $this->gateway->payment = ['status' => 'captured', 'amount' => $paise, 'order_id' => $orderId];

        return $this->get($this->verifyUrl($session, $orderId, $signature));
    }

    protected function verifyUrl(PaymentSession $session, string $orderId, ?string $signature = null): string
    {
        return route('payment.razorpay.verify', [
            'payment_session_uuid' => $session->uuid,
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => 'pay_1',
            'razorpay_signature' => $signature ?? hash_hmac('sha256', $orderId.'|pay_1', self::SECRET),
        ]);
    }

    protected function unpaidTransfer(B2bVendor $vendor, array $overrides = []): TransferBooking
    {
        return TransferBooking::create($overrides + [
            'b2b_vendor_id' => $vendor->id, 'booking_ref' => 'TRF-'.uniqid(), 'quoted_price' => 500, 'source_currency_code' => 'THB',
            'travel_date' => now()->addDays(5)->toDateString(), 'pickup_time' => '10:00', 'passengers' => 2,
            'customer_name' => 'Asha Patil', 'customer_email' => 'asha@example.test', 'customer_phone' => '+919811111111',
            'status' => 'pending', 'payment_status' => 'Pending',
        ]);
    }
}
