<?php

namespace Tests\Feature;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class TransferRouteCurrencyDisplayTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAsAgent();
    }

    private function routeAndVehicle(): array
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 10,
        ]);
        $vehicle = TransferVehicle::create([
            'name' => 'Sedan',
            'vehicle_type' => 'sedan',
            'capacity' => 3,
            'price' => 100,
            'is_active' => true,
        ]);
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
            'vehicle_prices' => [
                $vehicle->id => [
                    'base_price' => 100,
                    'admin_commission' => 0,
                    'discount' => 0,
                    'price' => 100,
                ],
            ],
            'allowed_vehicle_ids' => [$vehicle->id],
            'is_active' => true,
        ]);

        return [$route, $vehicle];
    }

    public function test_transfer_pages_render_route_source_currency(): void
    {
        [$route] = $this->routeAndVehicle();

        $this->get(route('transfer'))
            ->assertOk()
            ->assertSee('data-hk-currency="USD"', false)
            ->assertSee('$', false);

        $this->get(route('transfer.book', ['route' => $route->id]))
            ->assertOk()
            ->assertSee('data-currency-code="USD"', false)
            ->assertSee('data-currency-symbol="$"', false);
    }

    public function test_cart_enrichment_restores_currency_from_transfer_route(): void
    {
        [$route] = $this->routeAndVehicle();

        $this->withSession([
            'cart' => [[
                'id' => 'trf_test',
                'type' => 'transfer',
                'transfer_route_id' => $route->id,
                'title' => $route->title,
                'travel_date' => now()->addDay()->toDateString(),
                'pickup_time' => '10:00',
                'persons' => 1,
                'adults' => 1,
                'children' => 0,
                'infants' => 0,
                'total_price' => 100,
            ]],
        ])->get(route('cart'))->assertOk();

        $item = collect(session('cart'))->firstWhere('type', 'transfer');
        $this->assertSame('USD', $item['currency_code']);
        $this->assertSame('$', $item['currency_symbol']);
    }
}
