<?php

namespace Tests\Feature\Cart;

use App\Models\Booking;
use App\Models\CouponUsage;
use App\Models\TransferBooking;
use App\Models\TransferVehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Booking\Services\TicketPdf;

class CheckoutTest extends CartTestCase
{
    public function test_checkout_creates_bookings_for_the_vendor_and_the_typed_customer(): void
    {
        $vendor = $this->actingAsAgent();
        $activity = $this->addActivity($this->activity());
        $transfer = $this->addTransfer($this->transferRoute());

        $this->post(route('cart.checkout'), $this->checkoutForm([$activity, $transfer]))
            ->assertOk()->assertViewIs('frontend.cart-success')->assertSee('Asha Patil');

        $booking = Booking::sole();
        $this->assertSame($vendor->id, (int) $booking->b2b_vendor_id);
        $this->assertSame('Asha Patil', $booking->customer_name);
        $this->assertSame('asha@example.test', $booking->email);
        $this->assertSame('TG123', $booking->flight_number);
        $this->assertEquals(2000, $booking->total_amount);
        $this->assertSame('Pending', $booking->payment_status);

        $transferBooking = TransferBooking::sole();
        $this->assertSame($vendor->id, (int) $transferBooking->b2b_vendor_id);
        $this->assertSame('+919811111111', $transferBooking->customer_phone);
        $this->assertEquals(800, $transferBooking->quoted_price);
        $this->assertNull(session('cart'));
        $this->assertNull(session('cart_guest_contact'));
    }

    public function test_uploaded_documents_are_private_and_not_saved_on_the_vendor(): void
    {
        $vendor = $this->actingAsAgent();
        $id = $this->addActivity($this->activity());
        $before = $vendor->fresh()->getAttributes();

        $this->post(route('cart.checkout'), $this->checkoutForm([$id]))->assertOk();

        $booking = Booking::sole();
        foreach (['passport_front', 'passport_back', 'pan_card_registration', 'air_ticket', 'hotel_booking'] as $field) {
            $this->assertStringStartsWith('documents/', $booking->$field);
            Storage::disk('local')->assertExists($booking->$field);
            $this->assertFileDoesNotExist(public_path($booking->$field));
        }
        $this->assertSame($before, $vendor->fresh()->getAttributes());
    }

    public function test_prices_vendor_and_totals_sent_by_the_browser_are_ignored(): void
    {
        $vendor = $this->actingAsAgent();
        $other = $this->makeAgent();
        $id = $this->addActivity($this->activity());

        $this->post(route('cart.checkout'), $this->checkoutForm(
            [$id],
            ['b2b_vendor_id' => $other->id, 'coupon_discount' => 1999, 'total_price' => 1],
            ['total_price' => 1, 'unit_price' => 1, 'subtotal' => 1, 'payment_status' => 'Paid'],
        ))->assertOk();

        $booking = Booking::sole();
        $this->assertEquals(2000, $booking->total_amount);
        $this->assertSame('Pending', $booking->payment_status);
        $this->assertSame($vendor->id, (int) $booking->b2b_vendor_id);
    }

    public function test_an_item_whose_travel_date_has_passed_cannot_be_booked(): void
    {
        $this->actingAsAgent();
        $id = $this->addActivity($this->activity());
        $this->travel(2)->years();

        $this->post(route('cart.checkout'), $this->checkoutForm([$id]))->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_missing_customer_details_and_documents_are_rejected(): void
    {
        $this->actingAsAgent();
        $id = $this->addActivity($this->activity());

        $this->from(route('cart'))->post(route('cart.checkout'), $this->checkoutForm([$id], [
            'customer_name' => '', 'customer_email' => '', 'customer_phone' => '',
            'passport_front' => null, 'passport_back' => null, 'pan_card_registration' => null,
        ]))->assertRedirect(route('cart'))->assertSessionHasErrors([
            'customer_name', 'customer_email', 'customer_phone', 'passport_front', 'passport_back', 'pan_card_registration',
        ]);

        $this->assertSame(0, Booking::count());
        $this->get(route('cart'))->assertOk()->assertSee('is-invalid', false);
    }

    public function test_each_item_needs_its_own_contact_when_contacts_differ(): void
    {
        $this->actingAsAgent();
        $first = $this->addActivity($this->activity());
        $second = $this->addTransfer($this->transferRoute());
        $form = $this->checkoutForm([$first, $second], ['contact_info_mode' => 'different']);

        $this->post(route('cart.checkout'), $form)->assertSessionHasErrors(["items.{$first}.customer_name", "items.{$second}.customer_phone"]);

        foreach ([$first => 'Asha', $second => 'Ravi'] as $id => $name) {
            $form['items'][$id] += ['customer_name' => $name, 'customer_email' => strtolower($name).'@example.test', 'customer_phone' => '+919800000000'];
        }
        $this->post(route('cart.checkout'), $form)->assertOk();

        $this->assertSame('Asha', Booking::sole()->customer_name);
        $this->assertSame('Ravi', TransferBooking::sole()->customer_name);
    }

    public function test_executable_renamed_as_passport_is_rejected(): void
    {
        $this->actingAsAgent();
        $id = $this->addActivity($this->activity());
        $path = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($path, '<?php echo 1;');
        $file = new UploadedFile($path, 'passport.pdf', 'application/pdf', null, true);

        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['passport_front' => $file]))->assertSessionHasErrors('passport_front');
    }

    public function test_the_coupon_discount_in_the_notes_is_not_printed_on_the_voucher(): void
    {
        $this->actingAsAgent();
        $this->coupon();
        $id = $this->addActivity($this->activity(['type' => 'package']), ['notes' => 'Quiet room please']);
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['coupon_code' => 'SAVE10']))->assertOk();

        $booking = Booking::sole();
        $this->assertStringContainsString('Coupon SAVE10: -', $booking->notes);
        $booking->update(['payment_status' => 'Paid']);
        $voucher = app(TicketPdf::class)->voucher($booking)->getDomPDF()->outputHtml();

        $this->assertStringContainsString('Quiet room please', $voucher);
        $this->assertStringNotContainsString('Coupon', $voucher);
        $this->assertStringNotContainsString('SAVE10', $voucher);
    }

    public function test_coupon_discount_is_calculated_on_the_server_and_recorded_for_the_vendor(): void
    {
        $vendor = $this->actingAsAgent();
        $coupon = $this->coupon(['max_uses_per_customer' => 1]);
        $id = $this->addActivity($this->activity());

        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['coupon_code' => 'SAVE10']))->assertOk();

        $this->assertEquals(1800, Booking::sole()->total_amount);
        $usage = CouponUsage::sole();
        $this->assertSame($vendor->id, (int) $usage->b2b_vendor_id);
        $this->assertEquals(200, $usage->discount_amount);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $id = $this->addActivity($this->activity());
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], ['coupon_code' => 'SAVE10']))->assertSessionHasErrors('coupon_code');
        $this->assertSame(1, Booking::count());
    }

    public function test_child_price_is_the_same_in_the_cart_and_on_the_booking(): void
    {
        $this->actingAsAgent();
        $id = $this->addActivity($this->activity(), ['adults' => 1, 'children' => 1, 'activity_spots' => ['Parasailing']]);
        $this->assertSame(2400.0, session('cart')[0]['total_price']);

        $this->post(route('cart.checkout'), $this->checkoutForm([$id]))->assertOk();

        $this->assertEquals(2400, Booking::sole()->total_amount);
    }

    public function test_unknown_route_and_a_vehicle_of_another_route_are_rejected(): void
    {
        $this->actingAsAgent();
        $vehicle = fn (string $name) => TransferVehicle::create([
            'name' => $name, 'vehicle_type' => 'van', 'capacity' => 8, 'price' => 1, 'is_active' => true, 'available_for_activity' => true,
        ]);
        [$offered, $foreign] = [$vehicle('Van'), $vehicle('Coach')];
        $id = $this->addActivity($this->activity([
            'activity_mode' => 'pvt',
            'pvt_routes' => [['title' => 'Private', 'price' => 500, 'activity_vehicles' => [['vehicle_id' => $offered->id, 'price' => 700]]]],
        ]));

        $submit = fn (array $choice) => $this->post(route('cart.checkout'), $this->checkoutForm([$id], itemOverrides: $choice));

        $submit(['activity_route_index' => 9, 'activity_vehicle_selection_json' => json_encode([$offered->id => 1])])
            ->assertSessionHasErrors("items.{$id}.activity_route_index");
        $submit(['activity_vehicle_selection_json' => json_encode([$foreign->id => 1])])
            ->assertSessionHasErrors("items.{$id}.activity_vehicle_id");
        $submit(['activity_vehicle_selection_json' => '{}'])->assertSessionHasErrors("items.{$id}.activity_vehicle_id");
        $this->assertSame(0, Booking::count());

        $submit(['activity_vehicle_selection_json' => json_encode([$offered->id => 1])])->assertOk();
        $this->assertEquals(2700, Booking::sole()->total_amount);
    }

    public function test_failed_checkout_rolls_back_bookings_and_removes_the_files(): void
    {
        $this->actingAsAgent();
        $ids = [$this->addActivity($this->activity()), $this->addTransfer($this->transferRoute())];
        TransferBooking::creating(fn () => throw new \RuntimeException('Database is down'));

        $this->post(route('cart.checkout'), $this->checkoutForm($ids))->assertStatus(500);

        $this->assertSame(0, Booking::count());
        $this->assertSame([], Storage::disk('local')->allFiles('documents'));
        $this->assertCount(2, session('cart'));
        TransferBooking::flushEventListeners();
    }

    public function test_billing_state_is_optional_when_adding_and_required_for_each_item_at_checkout(): void
    {
        $this->actingAsAgent();
        $id = $this->addActivity($this->activity());
        $this->assertNull(session('cart')[0]['billing_state']);

        $this->post(route('cart.checkout'), $this->checkoutForm([$id], itemOverrides: ['billing_state' => '']))
            ->assertSessionHasErrors("items.{$id}.billing_state");
        $this->post(route('cart.checkout'), $this->checkoutForm([$id], itemOverrides: ['billing_state' => 'Goa']))->assertOk();

        $this->assertSame('Goa', Booking::sole()->billing_state);
    }

    public function test_empty_cart_goes_back_with_a_message(): void
    {
        $this->actingAsAgent();

        $this->post(route('cart.checkout'))->assertRedirect(route('cart'))->assertSessionHasErrors();
    }
}
