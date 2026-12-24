<?php

namespace Tests\Feature\Transfer;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

/** Expected amounts were recorded from the B2C TransferController before it was moved. */
class TransferPriceTest extends TestCase
{
    use ActsAsAgent, BooksTransfers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seedCatalog();
        $this->actingAsAgent();
    }

    public function test_vehicles_chosen_by_id_use_their_route_price(): void
    {
        $booking = $this->book(['vehicles_by_id' => [$this->etios->id => 2, $this->dzire->id => 1], 'adults' => 9, 'passengers' => 9]);

        $this->assertAmounts($booking, '3641.04', '182.05', '3823.09');
        $this->assertSame(['sedan' => 3], $booking->vehicle_selection);
    }

    public function test_vehicles_chosen_by_type_use_the_lowest_price_of_the_type(): void
    {
        $booking = $this->book(['vehicles_by_id' => null, 'vehicles' => ['sedan' => 1, 'van' => 2], 'billing_state' => 'Rajasthan']);

        $this->assertAmounts($booking, '9360.00', '468.00', '9828.00');
        $this->assertSame(['CGST', 'SGST'], array_column($booking->tax_breakdown, 'name'));
        $this->assertSame($this->van->id, $booking->vehicle_id);
        $this->assertStringContainsString('Transport: 1 x SEDAN, 2 x VAN', $booking->notes);
    }

    public function test_route_price_is_used_when_the_vehicle_has_no_price(): void
    {
        $this->dzire->update(['price' => 0]);

        $this->assertAmounts($this->book(['vehicles_by_id' => [$this->dzire->id => 2]]), '1872.00', '93.60', '1965.60');
    }

    public function test_amounts_sent_by_the_browser_are_ignored(): void
    {
        $booking = $this->book(['quoted_price' => 1, 'subtotal_amount' => 1, 'tax_amount' => 0, 'coupon_discount' => 1000, 'points_redeemed' => 500]);

        $this->assertAmounts($booking, '1300.52', '65.03', '1365.55');
    }

    private function assertAmounts($booking, string $subtotal, string $tax, string $total): void
    {
        $this->assertSame([$subtotal, $tax, $total], [$booking->subtotal_amount, $booking->tax_amount, $booking->quoted_price]);
    }
}
