<?php

namespace Tests\Unit;

use Tests\TestCase;

class ActivitySidebarAgePricingTest extends TestCase
{
    public function test_sidebar_hides_adult_and_child_price_rows(): void
    {
        $sidebar = file_get_contents(resource_path('views/frontend/partials/activity-book-sidebar.blade.php'));

        $this->assertStringNotContainsString('id="summary-adult-price-row"', $sidebar);
        $this->assertStringNotContainsString('id="summary-child-price-row"', $sidebar);
        $this->assertStringNotContainsString('Adult price:', $sidebar);
        $this->assertStringNotContainsString('Child price:', $sidebar);
        $this->assertStringContainsString('id="summary-per-person-row"', $sidebar);
    }

    public function test_activity_booking_script_keeps_per_person_visible(): void
    {
        $script = file_get_contents(public_path('assets/js/activity-booking.js'));

        $this->assertStringContainsString('function applyAgePricingSidebar(quote)', $script);
        $this->assertStringContainsString('perPersonRow.classList.remove', $script);
        $this->assertStringContainsString('function formatExactMoney', $script);
    }
}
