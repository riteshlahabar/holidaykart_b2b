<?php

namespace Tests\Feature\Transfer;

use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Support\TransferFilterOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class TransferBookingFlowTest extends TestCase
{
    use ActsAsAgent, BooksTransfers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_pages_with_empty_tables_show_the_empty_state_and_create_no_rows(): void
    {
        $this->actingAsAgent();

        $this->get(route('transfer'))->assertOk()->assertSee('No transfer routes available at the moment.');
        $this->get(route('transfer.book'))->assertOk()->assertSee('No vehicle types configured.');
        TransferFilterOptions::forHomeFilter();

        $this->assertSame([0, 0, 0], [TransferSpot::count(), TransferVehicle::count(), TransferRoute::count()]);
    }

    public function test_search_matches_every_word_of_the_keyword(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();
        TransferRoute::create(['title' => 'Phuket tour', 'is_active' => true]);

        $this->get(route('transfer', ['keyword' => 'pattaya bkk']))->assertOk()->assertSee('BKK to Pattaya')->assertDontSee('Phuket tour');
        $this->get(route('transfer', ['keyword' => ['x']]))->assertOk();
    }

    public function test_book_page_finds_the_route_by_id_spots_labels_or_a_similar_name(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();
        $airport = TransferSpot::create(['name' => 'Suvarnabhumi', 'city' => 'Bangkok', 'is_active' => true]);
        $city = TransferSpot::create(['name' => 'Pattaya City Center', 'is_active' => true]);
        $bySpot = TransferRoute::create(['title' => 'Spot route', 'is_active' => true, 'pickup_spot_id' => $airport->id, 'dropoff_spot_id' => $city->id]);

        $searches = [
            [['route' => $this->route->id], $this->route],
            [['pickup_spot_id' => $airport->id, 'dropoff_spot_id' => $city->id], $bySpot],
            [['pickup_custom' => ' bkk airport', 'dropoff_custom' => 'PATTAYA CITY'], $this->route],
            [['pickup_custom' => 'Suvarnabhumi Airport', 'dropoff_custom' => 'Pattaya City Center'], $bySpot],
        ];

        foreach ($searches as [$query, $expected]) {
            $this->assertSame($expected->id, $this->get(route('transfer.book', $query))->assertOk()->viewData('selectedRoute')?->id);
        }
        $this->assertNull($this->get(route('transfer.book', ['pickup_custom' => 'Krabi', 'dropoff_custom' => 'Pattaya']))->viewData('selectedRoute'));
    }

    public function test_booking_belongs_to_the_vendor_and_holds_only_the_customers_contact(): void
    {
        $vendor = $this->actingAsAgent(['phone' => '9111111111']);
        $other = $this->makeAgent();
        $this->seedCatalog();

        $booking = $this->book(['b2b_vendor_id' => $other->id, 'booking_for_other' => 0, 'status' => 'confirmed', 'payment_status' => 'Paid']);

        $this->assertSame($vendor->id, $booking->b2b_vendor_id);
        $this->assertSame(['Asha Rao', 'asha@example.test', '9812345678'], [$booking->customer_name, $booking->customer_email, $booking->customer_phone]);
        $this->assertSame(['pending', 'Pending'], [$booking->status, $booking->payment_status]);
        $this->assertSame('9111111111', $vendor->fresh()->phone);
        $this->assertStringStartsWith("Adults: 2, Children: 0, Infants: 0\nHotel Name: Hilton\nTransport: 1 x SEDAN\nRoute: BKK to Pattaya", $booking->notes);
    }

    public function test_customer_contact_and_trip_fields_are_required(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();

        $this->post(route('transfer.submit'), ['transfer_route_id' => $this->route->id])->assertSessionHasErrors([
            'customer_name', 'customer_email', 'customer_phone', 'travel_date', 'flight_number', 'hotel_name', 'air_ticket', 'passengers',
        ]);
        $this->assertSame(0, TransferBooking::count());
    }

    public function test_invalid_choices_are_refused(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();
        $hidden = TransferRoute::create(['title' => 'Old', 'price' => 1, 'is_active' => false]);
        $outside = $this->vehicle('Other car', 'suv', 6, 10);

        $cases = [
            ['vehicles', ['vehicles_by_id' => []]],
            ['vehicles', ['vehicles_by_id' => [$outside->id => 1]]],
            ['vehicles', ['adults' => 4, 'passengers' => 4]],
            ['vehicles', ['adults' => null, 'passengers' => 4]],
            ['travel_date', ['travel_date' => now()->toDateString()]],
            ['transfer_route_id', ['transfer_route_id' => $hidden->id]],
            ['pickup_spot_id', ['pickup_custom' => '']],
            ['air_ticket', ['air_ticket' => UploadedFile::fake()->createWithContent('ticket.php', '<?php echo 1;')]],
        ];

        foreach ($cases as [$field, $input]) {
            $this->post(route('transfer.submit'), $this->payload($input))->assertSessionHasErrors($field);
            session()->flush();
            $this->actingAsAgent();
        }
        $this->assertSame(0, TransferBooking::count());
    }

    public function test_hotel_to_hotel_trip_needs_no_flight_or_ticket(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();
        $this->route->update(['title' => 'Phuket Hotel to Krabi Hotel']);

        $booking = $this->book(['flight_number' => null, 'air_ticket' => null, 'hotel_name' => null]);

        $this->assertNull($booking->air_ticket);
    }

    public function test_air_ticket_is_stored_privately(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();

        $path = $this->book()->air_ticket;

        $this->assertStringStartsWith('documents/transfer-tickets/', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertFileDoesNotExist(public_path($path));
    }

    public function test_only_the_owner_opens_the_success_page_and_pdf(): void
    {
        $this->actingAsAgent();
        $this->seedCatalog();
        $ref = $this->book()->booking_ref;

        $this->get(route('transfer.success', $ref))->assertOk()->assertSee($ref)
            ->assertSee('Booking saved for Asha Rao')->assertDontSee(route('transfer.pdf', $ref), false);
        $this->get(route('transfer.pdf', $ref))->assertRedirect();

        TransferBooking::sole()->update(['payment_status' => 'Paid', 'status' => 'confirmed']);
        $this->get(route('transfer.success', $ref))->assertSee('Booking confirmed for Asha Rao')->assertSee(route('transfer.pdf', $ref), false);
        $pdf = $this->get(route('transfer.pdf', $ref))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->actingAsAgent();
        $this->get(route('transfer.success', $ref))->assertNotFound();
        $this->get(route('transfer.pdf', $ref))->assertNotFound();

        auth('agent')->logout();
        $this->get(route('transfer.pdf', $ref))->assertRedirect(route('agent.login'));
        $this->post(route('transfer.submit'), $this->payload())->assertRedirect(route('agent.login'));
    }
}
