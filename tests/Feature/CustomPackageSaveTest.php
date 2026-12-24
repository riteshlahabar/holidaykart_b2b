<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CustomPackageSave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\Front\CreatesCatalog;
use Tests\TestCase;

class CustomPackageSaveTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase;

    public function test_guest_cannot_save(): void
    {
        $this->postJson(route('packages.custom.save'), [])->assertUnauthorized();
    }

    public function test_save_stores_the_trip_for_seven_days(): void
    {
        $vendor = $this->actingAsAgent();
        [$route] = $this->makeTransfer();

        $this->postJson(route('packages.custom.save'), $this->tripPayload($route))
            ->assertOk()
            ->assertJson(['success' => true, 'valid_until' => now()->addDays(7)->setTimezone('Asia/Kolkata')->format('d/m/Y')]);

        $save = CustomPackageSave::sole();
        $this->assertSame($vendor->id, (int) $save->b2b_vendor_id);
        $this->assertSame('asha@example.test', $save->contact_email);
        $this->assertTrue($save->expires_at->between(now()->addDays(6), now()->addDays(8)));
        $this->assertSame($route->id, $save->days_data[0]['items'][0]['transfer_route_id']);
    }

    public function test_price_sent_by_the_browser_is_ignored(): void
    {
        $this->actingAsAgent();
        [$route] = $this->makeTransfer(100);
        $payload = $this->tripPayload($route);
        $payload['days_data'][0]['items'][0]['quoted_subtotal'] = 1;

        $quote = $this->postJson(route('packages.custom.quote-transfer'), [
            'transfer_route_id' => $route->id, 'vehicle_type' => 'sedan', 'vehicle_qty' => 2,
        ])->assertOk()->json('quote.subtotal');
        $this->postJson(route('packages.custom.save'), $payload)->assertOk();

        $this->assertGreaterThanOrEqual(200, $quote);
        $this->assertEquals($quote, (float) CustomPackageSave::sole()->total_amount);
    }

    public function test_private_activity_cannot_be_priced_without_its_vehicle(): void
    {
        $this->actingAsAgent();
        [$route, $vehicle] = $this->makeTransfer();
        $vehicle->forceFill(['available_for_activity' => true])->save();
        $activity = $this->makePackage([
            'type' => 'activity', 'activity_mode' => 'pvt',
            'pvt_routes' => [['title' => 'Day tour', 'price' => 50, 'activity_vehicles' => [['vehicle_id' => $vehicle->id, 'price' => 300]]]],
        ]);
        $item = ['type' => 'activity', 'package_id' => $activity->id, 'activity_service_mode' => 'pvt', 'activity_route_index' => 0];
        $payload = $this->tripPayload($route);

        $payload['days_data'][0]['items'] = [$item];
        $this->postJson(route('packages.custom.save'), $payload)->assertJsonValidationErrors('days_data');

        $payload['days_data'][0]['items'] = [$item + ['activity_vehicle_id' => $vehicle->id, 'activity_vehicle_qty' => 1]];
        $this->postJson(route('packages.custom.save'), $payload)->assertOk();
        $this->assertGreaterThanOrEqual(300, (float) CustomPackageSave::sole()->total_amount);
    }

    public function test_draft_and_pdf_open_only_for_its_vendor(): void
    {
        $this->actingAsAgent();
        [$route] = $this->makeTransfer();
        $this->postJson(route('packages.custom.save'), $this->tripPayload($route));
        $save = CustomPackageSave::sole();
        $restore = route('packages', ['tab' => 'customize', 'save' => $save->id]);

        $this->assertSame($save->id, $this->get($restore)->assertOk()->viewData('builderData')['restoreSave']['id']);
        $this->get(route('packages.custom.save.pdf', $save->id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAsAgent();
        $this->assertNull($this->get($restore)->assertOk()->viewData('builderData')['restoreSave']);
        $this->get(route('packages.custom.save.pdf', $save->id))->assertNotFound();
    }

    public function test_expired_draft_is_not_found_and_is_pruned(): void
    {
        $this->actingAsAgent();
        [$route] = $this->makeTransfer();
        $this->postJson(route('packages.custom.save'), $this->tripPayload($route));
        $expired = CustomPackageSave::sole();
        $expired->update(['expires_at' => now()->subMinute()]);

        $this->get(route('packages.custom.save.pdf', $expired->id))->assertNotFound();
        $this->postJson(route('packages.custom.save'), $this->tripPayload($route))->assertOk();

        $active = CustomPackageSave::sole();
        $this->assertNotSame($expired->id, $active->id);
        $this->artisan('custom-packages:prune')->assertSuccessful();
        $this->assertModelExists($active);
    }

    public function test_book_now_stores_the_customer_and_the_vendor(): void
    {
        Mail::fake();
        $vendor = $this->actingAsAgent();
        [$route] = $this->makeTransfer();

        $response = $this->postJson(route('packages.custom.book-now'), $this->tripPayload($route))->assertOk();

        $booking = Booking::sole();
        $response->assertJson(['redirect' => route('booking.success', $booking->booking_id)]);
        $this->assertSame($vendor->id, (int) $booking->b2b_vendor_id);
        $this->assertSame('Asha Customer', $booking->customer_name);
        $this->assertGreaterThanOrEqual(200, (float) $booking->total_amount);
        $this->get(route('booking.success', $booking->booking_id))->assertOk();
    }
}
