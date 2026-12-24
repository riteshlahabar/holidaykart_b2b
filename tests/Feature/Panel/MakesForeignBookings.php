<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use App\Models\PaymentSession;
use App\Models\Setting;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use Illuminate\Support\Facades\Cache;
use Modules\Shared\Currency\ManualRates;

/** Bookings priced in baht, and helpers to read the amounts on the vendor's pages. */
trait MakesForeignBookings
{
    /** @param  array<string, string>  $rates  INR per unit, as admin types them */
    protected function rates(array $rates): void
    {
        Setting::set(ManualRates::SETTING_KEY, $rates);
        $this->app->forgetScopedInstances();
    }

    protected function noRates(): void
    {
        Cache::flush();
        $this->rates([]);
    }

    protected function thbPackage(array $overrides = []): Booking
    {
        $thailand = TradingCountry::firstOrCreate(['currency_code' => 'THB'], ['name' => 'Thailand', 'code' => 'TH', 'currency_symbol' => '฿', 'is_active' => true]);

        return Booking::create($overrides + [
            'b2b_vendor_id' => $this->vendor->id, 'package_id' => $this->activity(['trading_country_id' => $thailand->id])->id,
            'customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9812345678', 'travel_date' => now()->addDays(5)->toDateString(), 'persons' => 2,
            'total_amount' => 737.79, 'subtotal_amount' => 702.66, 'tax_amount' => 35.13, 'tax_breakdown' => [['name' => 'GST', 'percentage' => 5, 'amount' => 35.13]],
            'booking_status' => 'Pending', 'payment_status' => 'Pending', 'display_currency_code' => null, 'activity_meta' => ['exchange_rate' => 1],
        ]);
    }

    protected function detailPage(Booking|TransferBooking $booking): string
    {
        $type = $booking instanceof Booking ? 'package' : 'transfer';

        return $this->get(route('agent.bookings.show', [$type, $booking->id]))->assertOk()->getContent();
    }

    /** The amount next to a label on the booking page, such as "₹ 1,957.87". Null when the line is not there. */
    protected function line(Booking|TransferBooking $booking, string $label): ?string
    {
        $found = preg_match('~>'.preg_quote($label, '~').'</(?:span|strong|small)><(?:span|strong|small)>([^<]+)<~u', $this->detailPage($booking), $match);

        return $found ? html_entity_decode($match[1]) : null;
    }

    protected function payNow(Booking|TransferBooking $booking): PaymentSession
    {
        [$route, $reference] = $booking instanceof Booking ? ['agent.pay.booking', $booking->booking_id] : ['agent.pay.transfer', $booking->booking_ref];
        $this->get(route($route, $reference))->assertSessionHasNoErrors()->assertRedirect();

        return PaymentSession::latest('id')->first();
    }

    /** Opens and pays a session the way the browser does. */
    protected function settle(PaymentSession $session): void
    {
        $this->createOrder($session)->assertOk();
        $order = 'order_'.$this->gateway->ordersCreated;
        $payment = 'pay_'.$session->id;
        $this->gateway->payment = ['status' => 'captured', 'amount' => $session->amountInPaise(), 'order_id' => $order];

        $this->get(route('payment.razorpay.verify', [
            'payment_session_uuid' => $session->uuid, 'razorpay_order_id' => $order, 'razorpay_payment_id' => $payment,
            'razorpay_signature' => hash_hmac('sha256', $order.'|'.$payment, self::SECRET),
        ]));
        $this->assertTrue($session->fresh()->isPaid());
    }

    protected function rupees(float|string $amount): string
    {
        return '₹ '.number_format((float) $amount, 2);
    }
}
