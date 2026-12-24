<?php

namespace Tests\Unit;

use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Services\TransferBookingService;
use App\Support\CurrencyFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferBookingCurrencyFormatterTest extends TestCase
{
    use RefreshDatabase;

    private function usdRoute(): TransferRoute
    {
        $country = TradingCountry::create([
            'name' => 'United States',
            'code' => 'US',
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => true,
            'sort_order' => 10,
        ]);

        return TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);
    }

    public function test_booking_formatters_use_snapshotted_source_currency(): void
    {
        $booking = new TransferBooking([
            'transfer_route_id' => $this->usdRoute()->id,
            'source_currency_code' => 'USD',
            'source_currency_symbol' => '$',
            'display_currency_code' => 'USD',
        ]);

        $this->assertSame('USD', $booking->currencyCode());
        $this->assertSame('$', $booking->currencySymbol());
        $this->assertSame('$ 100', CurrencyFormatter::formatForTransferBooking($booking, 100));
        $this->assertSame('$ 100', CurrencyFormatter::formatPdfForTransferBooking($booking, 100));
    }

    public function test_booking_without_snapshot_uses_route_then_legacy_thb_fallback(): void
    {
        $booking = new TransferBooking(['transfer_route_id' => $this->usdRoute()->id]);

        $this->assertSame('USD', $booking->currencyCode());
        $this->assertSame('$', $booking->currencySymbol());

        $legacy = new TransferBooking;
        $this->assertSame('THB', $legacy->currencyCode());
        $this->assertSame('฿', $legacy->currencySymbol());
    }

    public function test_booking_service_snapshots_route_currency(): void
    {
        $route = $this->usdRoute();

        $booking = app(TransferBookingService::class)->create([
            'transfer_route_id' => $route->id,
            'travel_date' => now()->addDay()->toDateString(),
            'passengers' => 1,
            'customer_name' => 'Test Customer',
            'customer_email' => 'test@example.com',
            'customer_phone' => '1234567890',
            'quoted_price' => 100,
        ]);

        $this->assertSame('USD', $booking->source_currency_code);
        $this->assertSame('$', $booking->source_currency_symbol);
    }
}
