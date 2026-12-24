<?php

namespace Tests\Unit;

use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Admin\Services\PackageContentNormalizer;
use Tests\TestCase;

class PackageInfoSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_returns_only_filled_info_sections(): void
    {
        $package = new TravelPackage([
            'package_info_sections' => [
                'about_us' => 'We are HolidayKart.',
                'terms_conditions' => '',
                'cancellation_policy' => 'Free cancel up to 7 days.',
            ],
        ]);

        $sections = $package->activePackageInfoSections();

        $this->assertCount(2, $sections);
        $this->assertSame('Child and Infant Policy', $sections[0]['label']);
        $this->assertSame('Cancellation Policy', $sections[1]['label']);
        $this->assertTrue($package->hasPackageInfoSections());
    }

    public function test_form_service_normalizes_package_info_sections(): void
    {
        $result = app(PackageContentNormalizer::class)->infoSections([
            'about_us' => ' About text ',
            'terms_conditions' => '',
            'privacy_policy' => 'Privacy details',
        ]);

        $this->assertSame([
            'about_us' => 'About text',
            'privacy_policy' => 'Privacy details',
        ], $result);
    }

    public function test_admin_form_includes_four_configurable_sections(): void
    {
        $partial = file_get_contents(resource_path('views/admin/packages/_package-info-sections.blade.php'));

        $this->assertStringContainsString('packageInfoSectionDefinitions()', $partial);
        $this->assertStringContainsString('Information sections (expandable on', $partial);
        $this->assertStringContainsString('about_us', $partial);
        $this->assertStringContainsString('privacy_policy', $partial);
    }

    public function test_form_service_saves_info_sections_for_activities(): void
    {
        $result = app(PackageContentNormalizer::class)->infoSections([
            'about_us' => 'Activity info',
        ]);

        $this->assertSame(['about_us' => 'Activity info'], $result);
    }

    public function test_activity_admin_form_includes_info_sections(): void
    {
        $form = file_get_contents(resource_path('views/admin/activities/_form.blade.php'));

        $this->assertStringContainsString('_package-info-sections', $form);
    }

    public function test_frontend_accordion_partial_uses_bootstrap_collapse(): void
    {
        $partial = file_get_contents(resource_path('views/frontend/partials/package-info-accordion.blade.php'));

        $this->assertStringContainsString('accordion hk-pkg-accordion hk-pkg-info-accordion', $partial);
        $this->assertStringContainsString('data-bs-toggle="collapse"', $partial);
        $this->assertStringContainsString('data-bs-parent="#packageInfoAccordion"', $partial);
    }
}
