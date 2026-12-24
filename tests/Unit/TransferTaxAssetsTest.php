<?php

namespace Tests\Unit;

use Tests\TestCase;

class TransferTaxAssetsTest extends TestCase
{
    public function test_transfer_page_loads_current_gst_calculator(): void
    {
        $page = file_get_contents(resource_path('views/frontend/transfer.blade.php'));
        $scripts = file_get_contents(resource_path('views/frontend/partials/transfer-scripts.blade.php'));

        $this->assertStringContainsString("@include('frontend.partials.transfer-scripts')", $page);
        $this->assertStringContainsString("asset('assets/js/gst-tax.js')", $scripts);
    }
}
