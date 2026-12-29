<?php

namespace Tests\Feature;

use App\Mail\CustomPackageLeadMail;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class CustomPackageStartInquiryTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    public function test_create_enquiry_saves_lead_and_emails_admin(): void
    {
        Mail::fake();
        $vendor = $this->actingAsAgent();
        Setting::set('contact_email', 'admin@holidaykart.test');

        $response = $this->postJson(route('packages.custom.start-inquiry'), [
            'travel_date' => now()->addDays(2)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'infants' => 0,
            'contact_name' => 'Guest Tester',
            'contact_email' => 'guest@example.com',
            'contact_phone' => '+91 98765 43210',
            'cities' => [
                [
                    'city' => 'Pattaya',
                    'transfer_city' => 'Bangkok',
                    'nights' => 2,
                ],
            ],
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('inquiries', [
            'b2b_vendor_id' => $vendor->id,
            'name' => 'Guest Tester',
            'email' => 'guest@example.com',
            'phone' => '+91 98765 43210',
            'subject' => 'Custom Package Enquiry Started',
        ]);

        $this->app->terminate();

        Mail::assertSent(CustomPackageLeadMail::class, function (CustomPackageLeadMail $mail) {
            return $mail->hasTo('admin@holidaykart.test')
                && $mail->leadData['contact_email'] === 'guest@example.com'
                && $mail->leadData['contact_phone'] === '+91 98765 43210'
                && $mail->leadData['cities'][0]['city'] === 'Pattaya';
        });
    }

    public function test_create_enquiry_requires_phone(): void
    {
        $this->actingAsAgent();

        $this->postJson(route('packages.custom.start-inquiry'), [
            'travel_date' => now()->addDays(2)->toDateString(),
            'adults' => 2,
            'contact_name' => 'Guest Tester',
            'contact_email' => 'guest@example.com',
            'cities' => [
                [
                    'city' => 'Pattaya',
                    'nights' => 1,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['contact_phone']);
    }

    public function test_customize_form_has_phone_and_city_dropdown(): void
    {
        $view = file_get_contents(resource_path('views/frontend/partials/packages/customize-builder.blade.php'));

        $this->assertStringContainsString('id="hkcb-contact-phone"', $view);
        $this->assertStringContainsString('hkcb-city-select', $view);
        $this->assertStringContainsString("builderData['cities']", $view);
        $this->assertStringContainsString('hk-cb-catalog', $view);
        $this->assertStringContainsString('hkcb-activity-boxes', $view);
        $this->assertStringContainsString('Search activities', $view);
        $this->assertStringContainsString('data-filter="arrival"', $view);
        $this->assertStringContainsString('Hotel to Hotel', $view);
        $this->assertStringContainsString('id="hkcb-save-continue"', $view);
        $this->assertStringContainsString('id="hkcb-book-now"', $view);
        $this->assertStringNotContainsString('Send Enquiry', $view);
        $this->assertStringContainsString('Valid for 7 days', $view);
        $this->assertStringNotContainsString('hkcb-activity-select', $view);
        $this->assertStringNotContainsString('hkcb-transfer-city-select', $view);
    }
}
