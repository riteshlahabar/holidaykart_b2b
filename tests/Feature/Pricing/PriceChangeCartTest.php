<?php

namespace Tests\Feature\Pricing;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\TravelPackage;
use Tests\Feature\Payment\PaymentTestCase;

class PriceChangeCartTest extends PaymentTestCase
{
    use SetsPriceChange;

    private const TRAVEL_DATE = '2027-02-01';

    protected function setUp(): void
    {
        parent::setUp();
        $this->period(10);
        $this->atIndianTime('2026-12-24 23:50');
    }

    public function test_an_item_added_before_the_period_is_sold_at_the_price_of_the_booking_day(): void
    {
        $package = $this->tripPackage();
        $package->taxes()->attach(Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]));
        $id = $this->addActivity($package, ['travel_date' => self::TRAVEL_DATE]);
        $this->assertCart(20000, 21000);

        $this->atIndianTime('2026-12-25 00:01');
        $this->get(route('cart'))->assertOk()->assertSee('data-cart-pre-tax="22000"', false)->assertDontSee('data-cart-pre-tax="20000"', false);
        $this->assertCart(22000, 23100);

        $this->assertSame(2310000, $this->order($id)->amountInPaise());
        $this->assertCart(22000, 23100);
    }

    public function test_checkout_uses_the_new_price_even_when_the_cart_page_was_opened_before_the_period(): void
    {
        $id = $this->addActivity($this->tripPackage(), ['travel_date' => self::TRAVEL_DATE]);
        $this->get(route('cart'))->assertSee('data-cart-pre-tax="20000"', false);

        $this->atIndianTime('2026-12-25 00:01');
        $session = $this->order($id);

        $this->assertSame(2200000, $session->amountInPaise());
        $this->get(route('payment.razorpay.show', $session->uuid))->assertOk()->assertSee('22,000.00');
    }

    public function test_an_item_added_during_the_period_goes_back_to_the_normal_price_after_it(): void
    {
        $this->atIndianTime('2026-12-31 23:50');
        $id = $this->addActivity($this->tripPackage(), ['travel_date' => self::TRAVEL_DATE]);
        $this->assertCart(22000, 22000);

        $this->atIndianTime('2027-01-01 00:00');
        $this->get(route('cart'))->assertSee('data-cart-pre-tax="20000"', false);
        $this->assertSame(2000000, $this->order($id)->amountInPaise());
    }

    public function test_a_coupon_is_worked_out_on_the_changed_price(): void
    {
        $this->coupon();
        $this->addActivity($this->tripPackage(), ['travel_date' => self::TRAVEL_DATE]);
        $this->atIndianTime('2026-12-25 10:00');

        $this->postJson(route('cart.validate-coupon'), ['code' => 'SAVE10'])->assertOk()->assertJsonPath('coupon.discount_amount', 2200);
    }

    public function test_the_vendor_discount_comes_off_the_changed_price_and_the_paid_booking_keeps_it(): void
    {
        $this->vendor->update(['discount_percent' => 10]);
        $this->atIndianTime('2026-12-31 23:50');
        $session = $this->order($this->addActivity($this->tripPackage(), ['travel_date' => self::TRAVEL_DATE]));
        $this->assertSame(1980000, $session->amountInPaise());
        $this->createOrder($session)->assertOk();

        // The period ends while the payment page is open: what was agreed at checkout is paid and saved.
        $this->atIndianTime('2027-01-01 00:05');
        $this->pay($session, paise: 1980000)->assertOk();

        $booking = Booking::sole();
        $this->assertEquals([22000, 11000, 10, 'Paid'], [$booking->total_amount, $booking->activity_meta['unit_price'], $booking->b2b_discount_percent, $booking->payment_status]);
    }

    public function test_an_unpaid_booking_keeps_its_price_when_it_is_paid_later(): void
    {
        $booking = $this->unpaidBooking($this->tripPackage());
        $this->assertEquals(20000, $booking->total_amount);

        $this->atIndianTime('2026-12-26 12:00');
        $this->get(route('agent.pay.booking', $booking->booking_id));
        $this->assertSame(2000000, PaymentSession::sole()->amountInPaise());
        $this->get(route('agent.bookings.show', ['package', $booking->id]))->assertOk()->assertSee('20,000')->assertDontSee('22,000');
        $this->assertEquals(20000, $booking->fresh()->total_amount);

        $during = $this->unpaidBooking($this->tripPackage());
        $this->atIndianTime('2027-01-05 12:00');
        $this->get(route('agent.pay.booking', $during->booking_id));
        $this->assertSame(2200000, PaymentSession::latest('id')->first()->amountInPaise());
    }

    public function test_activities_and_transfers_in_the_cart_keep_their_price(): void
    {
        $this->addActivity($this->activity(['price' => 1000]), ['travel_date' => self::TRAVEL_DATE]);
        $this->addTransfer($this->transferRoute(), ['travel_date' => self::TRAVEL_DATE]);
        $before = array_column(session('cart'), 'total_price');

        $this->atIndianTime('2026-12-26 12:00');
        $this->get(route('cart'))->assertOk();
        $this->assertSame($before, array_column(session('cart'), 'total_price'));
        $this->assertNotContains(0, $before);

        $this->post(route('cart.checkout'), $this->checkoutForm(array_column(session('cart'), 'id')))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals($before, array_column(session('cart'), 'total_price'));
    }

    private function assertCart(float $subtotal, float $total): void
    {
        $this->assertEquals([$subtotal, $total], [session('cart')[0]['subtotal'], session('cart')[0]['total_price']]);
    }

    private function order(string $itemId): PaymentSession
    {
        $this->post(route('cart.checkout'), $this->checkoutForm([$itemId]))->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::latest('id')->first();
    }

    private function unpaidBooking(TravelPackage $package): Booking
    {
        Setting::set('razorpay_enabled', '0');
        $this->post(route('book.submit'), [
            'package_id' => $package->id, 'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210',
            'travel_date' => self::TRAVEL_DATE, 'adults' => 2, 'children' => 0, 'infants' => 0, 'persons' => 2,
        ])->assertSessionHasNoErrors();
        Setting::set('razorpay_enabled', '1');

        return Booking::latest('id')->first();
    }
}
