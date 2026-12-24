<?php

namespace Tests\Feature\Cart;

use Illuminate\Support\Facades\Storage;

class AddToCartTest extends CartTestCase
{
    public function test_guest_cannot_use_the_cart(): void
    {
        $this->get(route('cart'))->assertRedirect(route('agent.login'));
        $this->postJson(route('cart.add'), ['type' => 'package'])->assertUnauthorized();
    }

    public function test_activity_is_added_with_the_server_price(): void
    {
        $this->actingAsAgent();

        $this->addActivity($this->activity(), [
            'activity_spots' => ['Parasailing'], 'total_price' => 1, 'unit_price' => 1, 'subtotal' => 1,
        ]);

        $item = session('cart')[0];
        $this->assertSame(2600.0, $item['total_price']);
        $this->assertSame('Parasailing', $item['selected_spots'][0]['name']);
        $this->get(route('cart'))->assertOk()->assertSee('Coral Island Tour');
    }

    public function test_transfer_is_added_with_the_route_price_and_a_private_ticket(): void
    {
        $this->actingAsAgent();

        $this->addTransfer($this->transferRoute(), ['price' => 1, 'total_price' => 1, 'air_ticket' => $this->pdf('ticket')]);

        $item = session('cart')[0];
        $this->assertSame(800.0, $item['total_price']);
        Storage::disk('local')->assertExists($item['air_ticket']);
        $this->assertStringStartsWith('documents/transfer-tickets/', $item['air_ticket']);
        $this->get(route('cart'))->assertOk()->assertSee('Airport to Pattaya');
    }

    public function test_transfer_needs_enough_seats(): void
    {
        $this->actingAsAgent();

        $this->postJson(route('cart.add'), [
            'type' => 'transfer', 'transfer_route_id' => $this->transferRoute()->id,
            'travel_date' => now()->addDays(5)->toDateString(), 'adults' => 5, 'vehicles' => ['sedan' => 1],
        ])->assertStatus(422)->assertJsonValidationErrors('vehicles');

        $this->assertEmpty(session('cart', []));
    }

    public function test_unpublished_package_and_unknown_type_are_rejected(): void
    {
        $this->actingAsAgent();

        $this->postJson(route('cart.add'), [
            'type' => 'package', 'package_id' => $this->activity(['status' => 'draft'])->id,
            'travel_date' => now()->addDay()->toDateString(), 'adults' => 1,
        ])->assertJsonValidationErrors('package_id');

        $this->postJson(route('cart.add'), ['type' => 'hotel', 'adults' => 1])->assertJsonValidationErrors('type');
    }

    public function test_group_package_is_limited_to_nine_guests(): void
    {
        $this->actingAsAgent();

        $this->postJson(route('cart.add'), [
            'type' => 'package', 'package_id' => $this->activity(['type' => 'package', 'activity_mode' => null])->id,
            'travel_date' => now()->addDay()->toDateString(), 'adults' => 10,
        ])->assertStatus(422)->assertJsonValidationErrors('adults');
    }

    public function test_activity_quote_comes_from_the_catalog(): void
    {
        $this->actingAsAgent();

        $this->postJson(route('cart.quote-activity'), [
            'package_id' => $this->activity()->id, 'persons' => 2, 'activity_route_index' => 0, 'activity_spots' => ['Parasailing'],
        ])->assertOk()->assertJsonPath('quote.total_price', 2600);
    }

    public function test_removing_the_last_item_also_forgets_the_customer(): void
    {
        $this->actingAsAgent();
        $id = $this->addTransfer($this->transferRoute(), ['customer_name' => 'Asha Patil']);

        $this->postJson(route('cart.remove'), ['id' => $id])->assertOk()->assertJson(['cart_count' => 0]);

        $this->assertNull(session('cart'));
        $this->assertNull(session('cart_guest_contact'));
    }
}
