<?php

namespace Tests\Unit;

use App\Services\TaxCalculator;
use App\Support\IndianStates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\BookingCore\Currency\RunsFrontendScripts;
use Tests\TestCase;

class CartTaxAggregationTest extends TestCase
{
    use RefreshDatabase, RunsFrontendScripts;

    private const TAXES = [['id' => 1, 'name' => 'GST', 'percentage' => 5], ['id' => 2, 'name' => 'TCS', 'percentage' => 2.5]];

    public function test_cart_uses_the_stored_taxes_until_a_billing_state_is_chosen(): void
    {
        $stored = [['name' => 'GST', 'percentage' => 5, 'amount' => 61.73], ['name' => 'TCS', 'percentage' => 2.5, 'amount' => 30.86]];

        $taxes = $this->cartTaxes(1234.56, '', $stored);

        $this->assertSame($stored, $taxes['lines']);
        $this->assertSame(92.59, $taxes['amount']);
    }

    #[DataProvider('states')]
    public function test_cart_calculates_the_same_taxes_as_the_server_for_the_chosen_state(string $state): void
    {
        $server = TaxCalculator::calculate(collect(self::TAXES)->map(fn (array $tax) => (object) $tax), 1234.56, $state);

        $cart = $this->cartTaxes(1234.56, $state, [['name' => 'Old', 'percentage' => 9, 'amount' => 999]]);

        $this->assertEquals($server['breakdown'], $cart['lines']);
        $this->assertEquals($server['tax_amount'], $cart['amount']);
    }

    public static function states(): array
    {
        return ['seller state' => ['Rajasthan'], 'other state' => ['Goa']];
    }

    public function test_cart_page_loads_the_calculators_before_the_totals(): void
    {
        $view = file_get_contents(resource_path('views/frontend/cart.blade.php'));
        $positions = array_map(fn (string $script) => strpos($view, "assets/js/{$script}"), ['gst-tax.js', 'cart-total.js', "cart-points.js') }}"]);

        $this->assertNotContains(false, $positions);
        $this->assertTrue($positions[0] < $positions[2] && $positions[1] < $positions[2]);
    }

    private function cartTaxes(float $preTax, string $state, array $stored): array
    {
        return $this->runScripts(['gst-tax.js', 'cart-total.js'], 'return HkCartTotal.itemTaxes(input, HkGstTax);', [
            'preTax' => $preTax, 'billingState' => $state, 'sellerState' => IndianStates::sellerState(),
            'taxesConfig' => self::TAXES, 'storedBreakdown' => $stored,
        ]);
    }
}
