<?php

namespace Tests\Feature;

use App\Mail\CustomPackageInquiryConfirmationMail;
use App\Mail\CustomPackageInquiryMail;
use App\Mail\PackageRequestInquiryMail;
use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\Front\CreatesCatalog;
use Tests\TestCase;

class PackageRequestSubmitTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase;

    private const CUSTOMER = ['customer_name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '9876543210', 'adults' => 2];

    public function test_request_is_saved_for_the_vendor_and_mailed(): void
    {
        Mail::fake();
        Setting::set('contact_email', 'admin@holidaykart.test');
        $vendor = $this->actingAsAgent();
        [$route] = $this->makeTransfer();

        $this->post(route('package-request.submit'), self::CUSTOMER + ['transfer_route_ids' => [$route->id]])
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $inquiry = Inquiry::sole();
        $this->assertSame($vendor->id, (int) $inquiry->b2b_vendor_id);
        $this->assertSame('Package Request Inquiry', $inquiry->subject);
        $this->assertStringContainsString('Transfers: Airport transfer', $inquiry->message);
        $this->app->terminate();
        Mail::assertSent(PackageRequestInquiryMail::class, fn ($mail) => $mail->hasTo('admin@holidaykart.test'));
    }

    public function test_request_is_kept_when_email_is_switched_off(): void
    {
        Setting::set('contact_email', 'admin@holidaykart.test');
        $this->actingAsAgent();
        [$route] = $this->makeTransfer();

        $this->post(route('package-request.submit'), self::CUSTOMER + ['transfer_route_ids' => [$route->id]])->assertSessionHas('success');

        $this->app->terminate();
        $this->assertSame(1, Inquiry::count());
    }

    public function test_at_least_one_item_is_needed(): void
    {
        $this->actingAsAgent();

        $this->post(route('package-request.submit'), self::CUSTOMER)->assertSessionHasErrors('selection');
        $this->assertSame(0, Inquiry::count());
    }

    public function test_custom_trip_inquiry_is_saved_and_mailed(): void
    {
        Mail::fake();
        Setting::set('contact_email', 'admin@holidaykart.test');
        $vendor = $this->actingAsAgent();
        [$route] = $this->makeTransfer();

        $this->postJson(route('packages.custom.submit-inquiry'), $this->tripPayload($route))->assertOk();

        $this->assertDatabaseHas('inquiries', [
            'b2b_vendor_id' => $vendor->id, 'name' => 'Asha Customer', 'subject' => 'Custom Package Inquiry',
        ]);
        $this->app->terminate();
        Mail::assertSent(CustomPackageInquiryMail::class, fn ($mail) => $mail->hasTo('admin@holidaykart.test') && str_contains($mail->render(), 'Day 1'));
        Mail::assertSent(CustomPackageInquiryConfirmationMail::class, fn ($mail) => $mail->hasTo('asha@example.test'));
    }
}
