<?php

namespace Tests\Unit;

use App\Services\TaxCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_slash_separated_gst_label_splits_into_cgst_and_sgst_for_rajasthan(): void
    {
        $taxes = collect([
            (object) [
                'id' => 1,
                'name' => 'CGST/IGST/SGST',
                'percentage' => 5,
            ],
        ]);

        $result = TaxCalculator::calculate($taxes, 6080, 'Rajasthan');

        $this->assertSame(['CGST', 'SGST'], array_column($result['breakdown'], 'name'));
        $this->assertSame([2.5, 2.5], array_column($result['breakdown'], 'percentage'));
        $this->assertSame([152.0, 152.0], array_column($result['breakdown'], 'amount'));
    }
}
