<?php

namespace Tests\Feature\Front;

use App\Models\Booking;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class PackageBookingTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function form(TravelPackage $package, array $overrides = []): array
    {
        return $overrides + [
            'package_id' => $package->id, 'customer_name' => 'Asha Customer', 'email' => 'asha@example.test',
            'phone' => '9876543210', 'travel_date' => now()->addWeek()->toDateString(),
            'persons' => 1, 'adults' => 2, 'children' => 1, 'infants' => 0,
        ];
    }

    public function test_booking_keeps_the_typed_customer_and_the_vendor(): void
    {
        $vendor = $this->actingAsAgent();
        $before = $vendor->fresh()->getAttributes();

        $response = $this->post(route('book.submit'), $this->form($this->makePackage(), [
            'b2b_vendor_id' => 999, 'total_amount' => 1, 'payment_status' => 'Paid', 'coupon_discount' => 500,
        ]));

        $booking = Booking::sole();
        $response->assertRedirect(route('booking.success', $booking->booking_id));
        $this->assertSame($vendor->id, (int) $booking->b2b_vendor_id);
        $this->assertSame(['Asha Customer', 'asha@example.test', '9876543210'], [$booking->customer_name, $booking->email, $booking->phone]);
        $this->assertSame(3, (int) $booking->persons);
        $this->assertSame('Pending', $booking->payment_status);
        $this->assertGreaterThan(1000, (float) $booking->total_amount);
        $this->assertSame($before, $vendor->fresh()->getAttributes());
    }

    public function test_customer_contact_details_are_required(): void
    {
        $this->actingAsAgent();

        $this->post(route('book.submit'), $this->form($this->makePackage(), ['customer_name' => '', 'email' => '', 'phone' => '']))
            ->assertSessionHasErrors(['customer_name', 'email', 'phone']);
        $this->assertSame(0, Booking::count());
    }

    public function test_contact_fields_are_shown_and_not_filled_from_the_vendor(): void
    {
        $vendor = $this->actingAsAgent();

        $this->get(route('packages.details', $this->makePackage()->slug))
            ->assertOk()
            ->assertSee('name="customer_name"', false)
            ->assertDontSee($vendor->email)
            ->assertDontSee($vendor->phone)
            ->assertDontSee('Booking for someone else?');
        $this->get(route('package-request'))->assertOk()->assertDontSee($vendor->email)->assertDontSee($vendor->phone);
    }

    public function test_groups_above_nine_are_refused_for_packages(): void
    {
        $this->actingAsAgent();

        $this->post(route('book.submit'), $this->form($this->makePackage(), ['adults' => 10]))->assertSessionHasErrors('persons');
    }

    public function test_packages_not_sold_online_are_refused(): void
    {
        $this->actingAsAgent();

        foreach ([['status' => 'draft'], ['inquiry_only' => true], ['slug' => 'custom-package', 'price' => 0]] as $state) {
            $this->post(route('book.submit'), $this->form($this->makePackage($state)))->assertSessionHasErrors('package_id');
        }
        $this->assertSame(0, Booking::count());
    }

    public function test_route_add_on_and_vehicle_must_be_offered(): void
    {
        $this->actingAsAgent();
        $van = TransferVehicle::create(['name' => 'Van', 'vehicle_type' => 'van', 'capacity' => 9, 'is_active' => true, 'available_for_activity' => true, 'activity_capacity' => 11]);
        $other = TransferVehicle::create(['name' => 'Bus', 'vehicle_type' => 'bus', 'capacity' => 9, 'is_active' => true, 'available_for_activity' => true, 'activity_capacity' => 20]);
        $package = $this->makePackage([
            'type' => 'activity', 'activity_mode' => 'both',
            'sic_routes' => [['title' => 'Shared', 'price' => 900]],
            'pvt_routes' => [['title' => 'R1', 'base_price' => 1000, 'spots' => [['name' => 'Parasailing', 'price' => 550]], 'activity_vehicles' => [['vehicle_id' => $van->id, 'price' => 2000]]]],
        ]);
        $good = ['activity_service_mode' => 'pvt', 'activity_route_index' => 0, 'activity_vehicle_id' => $van->id, 'activity_vehicle_qty' => 1, 'activity_spots' => '["Parasailing"]'];

        foreach ([
            'activity_route_index' => ['activity_route_index' => 99],
            'activity_spots' => ['activity_spots' => '["Parasailing","Free helicopter"]'],
            'activity_vehicle_id' => ['activity_vehicle_id' => $other->id],
        ] as $field => $bad) {
            $this->post(route('book.submit'), $this->form($package, $bad + $good))->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Booking::count());

        $this->post(route('book.submit'), $this->form($package, $good))->assertSessionHasNoErrors();
        $this->assertSame('Pending', Booking::sole()->booking_status);

        $this->post(route('book.submit'), $this->form($package, ['activity_service_mode' => 'sic', 'activity_spots' => '[]'] + $good))->assertSessionHasNoErrors();
        $this->assertEmpty(Booking::latest('id')->first()->activity_meta['vehicle_name'] ?? null);
    }

    public function test_a_package_without_a_price_is_refused(): void
    {
        $this->actingAsAgent();

        $this->post(route('book.submit'), $this->form($this->makePackage(['price' => 0, 'discount_price' => 0])))->assertSessionHasErrors('package_id');
        $this->assertSame(0, Booking::count());
    }

    public function test_only_the_vendor_who_booked_sees_the_booking_and_its_pdf(): void
    {
        $this->actingAsAgent();
        $this->post(route('book.submit'), $this->form($this->makePackage()));
        $id = Booking::sole()->booking_id;

        $this->get(route('booking.success', $id))->assertOk()->assertSee('Booking saved for Asha Customer')->assertSee('Pay to confirm it and get the PDF.')
            ->assertSee(route('agent.bookings.index'), false)->assertDontSee(route('booking.pdf', $id), false)->assertDontSee('Thank you');
        $this->get(route('booking.pdf', $id))->assertRedirect(route('agent.bookings.show', ['package', Booking::sole()->id]));

        Booking::sole()->update(['payment_status' => 'Paid', 'booking_status' => 'Confirmed']);
        $this->get(route('booking.success', $id))->assertSee('Booking confirmed for Asha Customer')->assertSee(route('booking.pdf', $id), false);
        $this->get(route('booking.pdf', $id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAsAgent();
        $this->get(route('booking.success', $id))->assertNotFound();
        $this->get(route('booking.pdf', $id))->assertNotFound();
    }

    public function test_b2c_bookings_without_a_vendor_stay_hidden(): void
    {
        $this->actingAsAgent();
        $this->post(route('book.submit'), $this->form($this->makePackage()));
        $booking = Booking::sole();
        $booking->forceFill(['b2b_vendor_id' => null])->save();

        $this->get(route('booking.success', $booking->booking_id))->assertNotFound();
    }
}
