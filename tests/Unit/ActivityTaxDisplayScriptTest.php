<?php

namespace Tests\Unit;

use Tests\TestCase;

class ActivityTaxDisplayScriptTest extends TestCase
{
    public function test_ajax_quote_uses_state_aware_tax_breakdown(): void
    {
        $script = file_get_contents(public_path('assets/js/activity-booking.js'));

        $this->assertStringContainsString(
            'var taxResult = taxDisplayFromQuote(quote);',
            $script
        );
        $this->assertStringContainsString(
            'quote.tax_breakdown',
            $script
        );
    }
}
