<?php

namespace Tests\Unit;

use Tests\TestCase;

class ActivitySicPricingPanelTest extends TestCase
{
    public function test_flat_sic_pricing_hides_when_routes_exist(): void
    {
        $script = file_get_contents(public_path('admin_assets/js/activity-form.js'));

        $this->assertStringContainsString('function syncSicPricingPanels()', $script);
        $this->assertStringContainsString('sic && !hasSicRoutes()', $script);
        $this->assertStringContainsString('syncSicPricingPanels();', $script);
    }
}
