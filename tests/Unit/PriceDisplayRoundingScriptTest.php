<?php

namespace Tests\Unit;

use Tests\Feature\BookingCore\Currency\RunsFrontendScripts;
use Tests\TestCase;

class PriceDisplayRoundingScriptTest extends TestCase
{
    use RunsFrontendScripts;

    public function test_gst_script_exposes_shared_display_rounding_helpers(): void
    {
        $script = file_get_contents(public_path('assets/js/gst-tax.js'));

        $this->assertStringContainsString('roundNative: roundNative', $script);
        $this->assertStringContainsString('toDisplayAmount: toDisplayAmount', $script);
        $this->assertStringContainsString('quoteTotalNative: quoteTotalNative', $script);
    }

    public function test_cart_tax_aggregation_rounds_native_amounts_before_converting(): void
    {
        // 10.006 is 10.01 first and then 1001.00; converting it unrounded would give 1000.60.
        $result = $this->runScripts(['cart-total.js'], 'const rate = (a, b) => a === b ? 1 : 100; return [
            HkCartTotal.payable([{total: 10.006, currency: "THB"}], null, "INR", rate).total, HkCartTotal.round2(1.005),
        ];');

        $this->assertEquals([1001, 1.01], $result);
    }

    public function test_activity_sidebar_total_matches_rounded_components(): void
    {
        $script = file_get_contents(public_path('assets/js/activity-booking.js'));

        $this->assertStringContainsString('window.HkGstTax.quoteTotalNative(taxResult)', $script);
    }
}
