<?php

namespace Tests\Unit;

use Tests\TestCase;

class ActivityAdminAgePricingFormTest extends TestCase
{
    public function test_activity_admin_form_includes_adult_and_child_base_price_fields(): void
    {
        $form = file_get_contents(resource_path('views/admin/activities/_form.blade.php'));

        $this->assertStringContainsString('name="adult_base_price"', $form);
        $this->assertStringContainsString('name="children_base_price"', $form);
    }

    public function test_activity_form_starts_with_flat_sic_pricing_hidden(): void
    {
        $form = file_get_contents(resource_path('views/admin/activities/_form.blade.php'));

        $this->assertStringContainsString('id="sic_pricing_panel"', $form);
        $this->assertStringContainsString('style="display:none"', $form);
    }
}
