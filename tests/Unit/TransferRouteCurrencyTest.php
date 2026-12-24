<?php

namespace Tests\Unit;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferRouteCurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_uses_its_trading_country_currency(): void
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);

        $this->assertTrue($route->tradingCountry->is($country));
        $this->assertSame('USD', $route->currencyCode());
        $this->assertSame('$', $route->currencySymbol());
        $this->assertSame('$1,250', $route->formattedPrice(1250));
    }

    public function test_legacy_route_without_country_falls_back_to_thb(): void
    {
        $route = new TransferRoute(['title' => 'Legacy route']);

        $this->assertSame('THB', $route->currencyCode());
        $this->assertSame('฿', $route->currencySymbol());
        $this->assertSame('฿1,250', $route->formattedPrice(1250));
    }
}
