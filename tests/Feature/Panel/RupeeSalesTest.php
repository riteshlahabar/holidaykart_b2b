<?php

namespace Tests\Feature\Panel;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Payment\PaymentTestCase;

/** The Sales card adds up the rupee amounts that the list shows. */
class RupeeSalesTest extends PaymentTestCase
{
    use MakesForeignBookings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rates(['THB' => '2.6537', 'SGD' => '64.1239']);
    }

    public function test_one_rupee_total_for_every_kind_of_booking(): void
    {
        $this->everyKind();
        $this->rates(['THB' => '2.6500', 'SGD' => '64.5000']);

        $list = $this->get(route('agent.bookings.index'))->assertOk()->viewData('bookings');
        $total = $list->sum(fn ($booking) => $booking->price()->of($booking->total()));
        $tax = $list->sum(fn ($booking) => $booking->price()->of($booking->record()->tax_amount));

        $this->assertCount(9, $list);
        foreach (['agent.dashboard', 'agent.reports.index'] as $page) {
            $response = $this->get(route($page))->assertOk()->assertSee('INR')->assertDontSee('฿')->assertDontSee('Rate not available');
            $line = $response->viewData('sales')->sole();
            $this->assertSame([$this->rupees($total), $this->rupees($tax)], [$this->rupees($line->sales), $this->rupees($line->tax)]);
            $response->assertSee('Tax included: '.$this->rupees($tax));
        }
    }

    public function test_cancelled_and_foreign_bookings_are_never_counted(): void
    {
        $this->thbPackage();
        $this->thbPackage(['booking_status' => 'Cancelled', 'total_amount' => 5000]);
        $this->unpaidTransfer($this->makeAgent(), ['quoted_price' => 7777]);
        $this->thbPackage(['b2b_vendor_id' => null, 'total_amount' => 8888]);

        $this->assertSame('₹ 1,957.87', $this->rupees($this->sales()->sole()->sales));
    }

    /** A payment of another vendor must not give its rate, even if a booking pointed at it. */
    public function test_payment_of_another_vendor_gives_no_rate(): void
    {
        $mine = $this->vendor;
        $this->vendor = $this->actingAsAgent();
        $theirs = $this->unpaidTransfer($this->vendor);
        $this->settle($this->payNow($theirs));
        $this->rates(['THB' => '3.1000']);
        $this->vendor = $mine;
        $this->actingAs($mine, 'agent');
        $this->unpaidTransfer($mine, ['payment_status' => 'Paid', 'payment_session_id' => $theirs->fresh()->payment_session_id]);

        $this->assertSame('₹ 1,550.00', $this->rupees($this->sales()->sole()->sales));
        $this->get(route('agent.bookings.index'))->assertSee('₹ 1,550.00');
    }

    public function test_bookings_without_a_rate_get_their_own_line(): void
    {
        $this->thbPackage();
        $this->thbPackage(['total_amount' => 100, 'tax_amount' => 0, 'activity_meta' => ['is_custom' => true, 'currency_code' => 'MYR']])
            ->package->update(['slug' => 'custom-package']);

        $sales = $this->sales();
        $this->assertSame(['INR' => '1,957.87', 'MYR' => '100.00'], $sales->mapWithKeys(fn ($line) => [$line->currency => number_format((float) $line->sales, 2)])->all());
        $this->get(route('agent.dashboard'))->assertSee('₹ 1,957.87')->assertSee('RM 100.00')->assertSee('Rate not available');
    }

    public function test_number_of_queries_does_not_grow_with_the_bookings(): void
    {
        $this->everyKind();
        $before = $this->queriesOfDashboard();
        foreach (range(1, 15) as $n) {
            $this->thbPackage(['activity_meta' => ['exchange_rate' => 2 + $n / 100], 'display_currency_code' => 'INR']);
            $this->settle($this->payNow($this->unpaidTransfer($this->vendor)));
        }

        $this->assertLessThanOrEqual($before, $this->queriesOfDashboard());
    }

    /** Nine bookings: package, custom package and transfer, with every way to find a rate. */
    private function everyKind(): void
    {
        $this->thbPackage(['total_amount' => 100.5, 'subtotal_amount' => 95.7, 'tax_amount' => 4.8]);
        $this->thbPackage(['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 2.4657534246575343]]);
        $this->thbPackage(['display_currency_code' => 'INR', 'activity_meta' => ['exchange_rate' => 1]]);
        $this->thbPackage(['display_currency_code' => 'INR', 'activity_meta' => null]);
        $this->thbPackage(['activity_meta' => ['is_custom' => true, 'currency_code' => 'SGD'], 'total_amount' => 512.35])->package->update(['slug' => 'custom-package']);
        Booking::create(['package_id' => $this->activity()->id, 'total_amount' => 4321.09, 'tax_amount' => 21.09, 'display_currency_code' => 'INR'] + $this->thbPackage()->only(
            ['b2b_vendor_id', 'customer_name', 'email', 'phone', 'travel_date', 'persons'],
        ));
        $this->unpaidTransfer($this->vendor, ['quoted_price' => 333.33, 'display_currency_code' => 'INR', 'exchange_rate' => 2.51]);
        $this->settle($this->payNow($this->unpaidTransfer($this->vendor, ['quoted_price' => 812.47, 'tax_amount' => 38.69])));
    }

    private function sales()
    {
        return $this->get(route('agent.dashboard'))->assertOk()->viewData('sales');
    }

    private function queriesOfDashboard(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('agent.dashboard'))->assertOk();
        DB::disableQueryLog();

        // "Pay now" reads the Razorpay settings for every row; that is not about amounts.
        return collect(DB::getQueryLog())->reject(fn (array $query): bool => str_contains($query['query'], 'settings'))->count();
    }
}
