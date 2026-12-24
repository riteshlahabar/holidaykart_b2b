<?php

namespace Tests\Feature\Panel;

use App\Models\TravelPackage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Shared\Contracts\PrivateDocumentStore;

class BookingChangeTest extends PanelTestCase
{
    private const FORBIDDEN = [
        'total_amount' => 1, 'quoted_price' => 1, 'subtotal_amount' => 1, 'tax_amount' => 0, 'payment_status' => 'Paid',
        'booking_status' => 'Confirmed', 'status' => 'confirmed', 'vendor_id' => 5, 'b2b_vendor_id' => 999,
        'persons' => 50, 'passengers' => 50, 'base_price' => 1, 'discount' => 900, 'booking_id' => 'HK-HACK', 'booking_ref' => 'HACK',
    ];

    public function test_detail_page_hides_supplier_costs(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor);
        $transfer = $this->transferBooking($vendor);

        $this->get(route('agent.bookings.show', ['package', $package->id]))->assertOk()
            ->assertSee('Asha Patil')->assertSee('Goa Tour')->assertSee('2,100.00')->assertDontSee('777')->assertDontSee('333.00');
        $this->get(route('agent.bookings.show', ['transfer', $transfer->id]))->assertOk()
            ->assertSee('Ravi Shah')->assertSee('Airport')->assertDontSee('888');
    }

    public function test_update_saves_customer_details_and_ignores_forbidden_fields(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor);
        $transfer = $this->transferBooking($vendor);
        $date = $transfer->travel_date->toDateString();

        $this->put(route('agent.bookings.update', ['package', $package->id]), $this->customerForm() + self::FORBIDDEN)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->put(route('agent.bookings.update', ['transfer', $transfer->id]), $this->customerForm() + self::FORBIDDEN)
            ->assertRedirect()->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame(['New Name', 'new@example.test', '9833333333'], [$package->customer_name, $package->email, $package->phone]);
        $this->assertSame(now()->addDays(20)->toDateString(), $package->travel_date->toDateString());
        $this->assertSame(['2100.00', 2, 'Pending', 'Pending', null, $vendor->id], [
            $package->total_amount, $package->persons, $package->payment_status, $package->booking_status, $package->vendor_id, $package->b2b_vendor_id,
        ]);

        $transfer->refresh();
        $this->assertSame(['New Name', 'new@example.test'], [$transfer->customer_name, $transfer->customer_email]);
        $this->assertSame(['1500.00', 3, 'pending', $vendor->id, $date], [
            $transfer->quoted_price, $transfer->passengers, $transfer->status, $transfer->b2b_vendor_id, $transfer->travel_date->toDateString(),
        ]);
    }

    public function test_update_shows_field_errors_and_protects_guest_counts(): void
    {
        $booking = $this->packageBooking($this->actingAsAgent());
        $route = route('agent.bookings.update', ['package', $booking->id]);

        $this->put($route, $this->customerForm(['customer_name' => '', 'email' => 'bad', 'travel_date' => '2020-01-01']))
            ->assertSessionHasErrors(['customer_name', 'email', 'travel_date']);

        foreach (['Adults: 9, Children: 0, Infants: 0', 'Window seat', ''] as $notes) {
            $this->put($route, $this->customerForm(['notes' => $notes]))->assertSessionHasErrors('notes');
        }
    }

    public function test_activity_cannot_move_to_its_weekly_off_day(): void
    {
        $booking = $this->packageBooking($this->actingAsAgent());
        $sunday = now()->addWeeks(2)->next('Sunday')->toDateString();
        TravelPackage::query()->whereKey($booking->package_id)->first()->update(['type' => 'activity', 'weekday_off' => [0]]);

        $this->put(route('agent.bookings.update', ['package', $booking->id]), $this->customerForm(['travel_date' => $sunday]))
            ->assertSessionHasErrors('travel_date');
    }

    public function test_cancel_changes_only_the_status_and_then_locks_the_booking(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor, ['payment_status' => 'Paid']);
        $transfer = $this->transferBooking($vendor);

        $this->patch(route('agent.bookings.cancel', ['package', $package->id]))->assertSessionHas('success');
        $this->patch(route('agent.bookings.cancel', ['transfer', $transfer->id]))->assertSessionHas('success');

        $this->assertSame(['Cancelled', 'Paid'], [$package->fresh()->booking_status, $package->fresh()->payment_status]);
        $this->assertSame('cancelled', $transfer->fresh()->status);

        $this->patch(route('agent.bookings.cancel', ['package', $package->id]))->assertSessionHas('error');
        $this->put(route('agent.bookings.update', ['package', $package->id]), $this->customerForm())->assertSessionHas('error');
        $this->put(route('agent.bookings.driver', ['package', $package->id]), ['driver_name' => 'X'])->assertSessionHas('error');
        $this->assertSame('Asha Patil', $package->fresh()->customer_name);
        $this->get(route('agent.bookings.show', ['package', $package->id]))->assertOk()->assertDontSee('Cancel Booking');
    }

    public function test_documents_are_served_only_for_whitelisted_fields(): void
    {
        Storage::fake('local');
        $path = app(PrivateDocumentStore::class)->put(UploadedFile::fake()->image('passport.png'), 'booking-documents');
        $booking = $this->packageBooking($this->actingAsAgent(), ['passport_front' => $path, 'pan_card_registration' => '../.env']);
        $url = fn (string $field): string => url("/agent/bookings/package/{$booking->id}/documents/{$field}");

        $this->get($url('passport_front'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get($url('passport_back'))->assertNotFound();
        $this->get($url('pan_card_registration'))->assertNotFound();
        $this->get($url('notes'))->assertNotFound();
    }
}
