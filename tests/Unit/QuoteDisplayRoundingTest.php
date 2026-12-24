<?php

namespace Tests\Unit;

use App\Support\QuoteDisplayRounding;
use Tests\TestCase;

class QuoteDisplayRoundingTest extends TestCase
{
    public function test_keeps_exact_two_decimal_tax_lines_and_total(): void
    {
        $quote = QuoteDisplayRounding::apply([
            'unit_price' => 6117,
            'subtotal' => 6117.0,
            'tax_amount' => 305.85,
            'tax_breakdown' => [
                ['name' => 'CGST', 'percentage' => 2.5, 'amount' => 152.925],
                ['name' => 'SGST', 'percentage' => 2.5, 'amount' => 152.925],
            ],
            'total_price' => 6422.85,
        ]);

        $this->assertSame(6117.0, $quote['subtotal']);
        $this->assertSame([152.93, 152.93], array_column($quote['tax_breakdown'], 'amount'));
        $this->assertSame(305.86, $quote['tax_amount']);
        $this->assertSame(6422.86, $quote['total_price']);
    }

    public function test_does_not_round_to_whole_currency_units(): void
    {
        $quote = QuoteDisplayRounding::apply([
            'subtotal' => 2483.52,
            'tax_breakdown' => [
                ['name' => 'IGST', 'percentage' => 5, 'amount' => 124.176],
            ],
            'tax_amount' => 124.176,
            'total_price' => 2607.696,
        ]);

        $this->assertSame(2483.52, $quote['subtotal']);
        $this->assertSame(124.18, $quote['tax_breakdown'][0]['amount']);
        $this->assertSame(124.18, $quote['tax_amount']);
        $this->assertSame(2607.7, $quote['total_price']);
    }
}
