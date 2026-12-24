<?php

namespace Tests\Unit;

use Tests\TestCase;

class CartAddBillingStateTest extends TestCase
{
    public function test_cart_refreshes_activity_quotes_when_billing_state_is_selected_on_load(): void
    {
        $script = file_get_contents(public_path('assets/js/cart-points.js'));

        $this->assertStringContainsString(
            'window.refreshAllCartActivityQuotes(refreshCartTotals)',
            $script
        );
        $this->assertStringContainsString(
            'window.HkGstTax.getBillingState(card)',
            $script
        );
        $this->assertStringContainsString(
            'Taxes & fees',
            $script
        );
    }

    public function test_product_pages_do_not_include_billing_state_select(): void
    {
        $package = file_get_contents(resource_path('views/frontend/package-details.blade.php'));
        $activity = file_get_contents(resource_path('views/frontend/partials/activity-book-sidebar.blade.php'));
        $transfer = file_get_contents(resource_path('views/frontend/transfer.blade.php'));
        $cart = file_get_contents(resource_path('views/frontend/cart.blade.php'));

        $this->assertStringNotContainsString('billing-state-select', $package);
        $this->assertStringNotContainsString('billing-state-select', $activity);
        $this->assertStringNotContainsString('billing-state-select', $transfer);
        $this->assertStringContainsString("items['.\$item['id'].'][billing_state]", $cart);
    }
}
