<?php

namespace Tests\Unit;

use Tests\TestCase;

class CartSummaryLayoutTest extends TestCase
{
    public function test_order_summary_contains_only_one_grand_total_row(): void
    {
        $view = file_get_contents(resource_path('views/frontend/cart.blade.php'));

        $this->assertSame(
            1,
            substr_count($view, 'cart-summary-line__label">Grand Total')
        );
    }
}
