<?php

namespace Tests\Feature\Cart;

use App\Models\TradingCountry;

class CartPageTest extends CartTestCase
{
    public function test_customer_fields_and_documents_are_always_shown_and_never_filled_from_the_vendor(): void
    {
        $vendor = $this->actingAsAgent(['name' => 'Vendor Owner', 'email' => 'owner@vendor.test']);
        $this->addActivity($this->activity());

        $this->get(route('cart'))->assertOk()
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="customer_email"', false)
            ->assertSee('name="customer_phone"', false)
            ->assertSee('name="passport_front"', false)
            ->assertSee('name="passport_back"', false)
            ->assertSee('name="pan_card_registration"', false)
            ->assertDontSee('value="Vendor Owner"', false)
            ->assertDontSee('value="owner@vendor.test"', false)
            ->assertDontSee('value="'.$vendor->phone.'"', false)
            ->assertDontSee('booking_for_other', false)
            ->assertDontSee('redeem', false);
    }

    public function test_transfer_shows_the_currency_of_its_route(): void
    {
        $country = TradingCountry::create([
            'name' => 'United States', 'code' => 'US', 'currency_code' => 'USD', 'currency_symbol' => '$', 'is_active' => true, 'sort_order' => 10,
        ]);
        $route = $this->transferRoute();
        $route->update(['trading_country_id' => $country->id]);
        $this->actingAsAgent();

        $this->withSession(['cart' => [[
            'id' => 'trf_old', 'type' => 'transfer', 'transfer_route_id' => $route->id, 'title' => $route->title,
            'travel_date' => now()->addDay()->toDateString(), 'persons' => 1, 'adults' => 1, 'children' => 0, 'infants' => 0, 'total_price' => 100,
        ]]])->get(route('cart'))->assertOk();

        $this->assertSame('USD', session('cart')[0]['currency_code']);
        $this->assertSame('$', session('cart')[0]['currency_symbol']);
    }

    public function test_coupon_is_checked_against_the_cart_and_counted_per_vendor(): void
    {
        $other = $this->makeAgent();
        $coupon = $this->coupon(['max_uses_per_customer' => 1]);
        $coupon->recordUsage(100, $other->id, 'x@example.test', 'HK-1');

        $vendor = $this->actingAsAgent();
        $this->postJson(route('cart.validate-coupon'), ['code' => 'SAVE10'])->assertStatus(422)->assertJson(['message' => 'Your cart is empty.']);

        $this->addActivity($this->activity());
        $this->postJson(route('cart.validate-coupon'), ['code' => 'nope'])->assertStatus(422)->assertJson(['message' => 'Invalid coupon code.']);
        $this->postJson(route('cart.validate-coupon'), ['code' => 'save10'])->assertOk()->assertJsonPath('coupon.discount_amount', 200);

        $coupon->recordUsage(100, $vendor->id, 'x@example.test', 'HK-2');
        $this->postJson(route('cart.validate-coupon'), ['code' => 'SAVE10'])->assertStatus(422);
    }
}
