<?php

namespace Tests\Unit;

use Tests\TestCase;

class PackageTransferSearchAndInquiryTest extends TestCase
{
    public function test_package_detail_includes_transfer_search_partial(): void
    {
        $view = file_get_contents(resource_path('views/frontend/package-details.blade.php'));

        $this->assertStringContainsString("package-transfer-search", $view);
    }

    public function test_package_request_has_transfer_search_input(): void
    {
        $view = file_get_contents(resource_path('views/frontend/package-request.blade.php'));

        $this->assertStringContainsString('id="transfer-search-input"', $view);
        $this->assertStringContainsString('data-search-text=', $view);
    }
}
