<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingStateSelectTest extends TestCase
{
    use RefreshDatabase;

    public function test_tax_explanation_is_hidden_from_customers(): void
    {
        $this->view('frontend.partials.billing-state-select')
            ->assertDontSee('Rajasthan customers see CGST + SGST; other states see IGST.');
    }
}
