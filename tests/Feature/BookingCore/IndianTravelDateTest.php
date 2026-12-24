<?php

namespace Tests\Feature\BookingCore;

use App\Models\Setting;
use App\Support\TransferBookingRules;
use Illuminate\Support\Facades\Validator;
use Modules\Shared\Rules\NotBeforeToday;
use Tests\Feature\Cart\CartTestCase;

/** 20:00 UTC on 10/01/2027 is 01:30 on 11/01/2027 in India. */
class IndianTravelDateTest extends CartTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-10 20:00:00');
        Setting::set('transfer_advance_booking_restriction', '0');
        $this->actingAsAgent();
    }

    public function test_cart_refuses_yesterday_and_accepts_today_in_india(): void
    {
        $package = ['type' => 'package', 'package_id' => $this->activity()->id, 'adults' => 2];
        $transfer = ['type' => 'transfer', 'transfer_route_id' => $this->transferRoute()->id, 'adults' => 2, 'vehicles' => ['sedan' => 1]];

        foreach ([$package, $transfer] as $item) {
            $this->postJson(route('cart.add'), $item + ['travel_date' => '2027-01-10'])->assertJsonValidationErrors('travel_date');
            $this->postJson(route('cart.add'), $item + ['travel_date' => '2027-01-11'])->assertOk();
        }
    }

    public function test_package_and_transfer_forms_refuse_yesterday_in_india(): void
    {
        $package = $this->activity();
        $route = $this->transferRoute();

        $this->post(route('book.submit'), ['package_id' => $package->id, 'travel_date' => '2027-01-10'])->assertSessionHasErrors(['travel_date' => 'Please select today or a future date.']);
        $this->post(route('book.submit'), ['package_id' => $package->id, 'travel_date' => '2027-01-11'])->assertSessionDoesntHaveErrors('travel_date');
        $this->post(route('transfer.submit'), ['transfer_route_id' => $route->id, 'travel_date' => '2027-01-10'])->assertSessionHasErrors('travel_date');
        $this->post(route('transfer.submit'), ['transfer_route_id' => $route->id, 'travel_date' => '2027-01-11'])->assertSessionDoesntHaveErrors('travel_date');
    }

    public function test_advance_restriction_counts_from_today_in_india(): void
    {
        Setting::set('transfer_advance_booking_restriction', '1');

        $this->assertSame('2027-01-13', TransferBookingRules::minTravelDateString());
        $this->assertFalse(TransferBookingRules::isAllowedDate('2027-01-12'));
        $this->assertTrue(TransferBookingRules::isClosedDate('2027-01-12'));
        $this->assertTrue(TransferBookingRules::isAllowedDate('2027-01-13'));
    }

    public function test_rule_leaves_values_that_are_no_date_to_the_date_rule(): void
    {
        $this->assertSame(
            ['The travel date field must be a valid date.'],
            Validator::make(['travel_date' => 'soon-ish'], ['travel_date' => ['required', 'date', new NotBeforeToday]])->errors()->get('travel_date'),
        );
    }
}
