<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class PackageRequestSidebarOrderTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    public function test_added_items_card_appears_before_contact_actions(): void
    {
        $this->actingAsAgent();

        $this->get(route('package-request'))
            ->assertOk()
            ->assertSeeInOrder([
                'How it works',
                'Added Package Items',
                'Chat on WhatsApp',
                'Contact Us',
            ]);
    }
}
