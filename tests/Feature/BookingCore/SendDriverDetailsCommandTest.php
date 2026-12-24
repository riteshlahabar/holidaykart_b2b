<?php

namespace Tests\Feature\BookingCore;

use App\Models\Setting;
use App\Models\TransferBooking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendDriverDetailsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        foreach (['whatsapp_enabled' => '1', 'whatsapp_client_id' => 'client', 'whatsapp_api_key' => 'key'] as $key => $value) {
            Setting::set($key, $value);
        }
    }

    public function test_pickup_time_is_read_as_indian_time(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $booking = $this->booking('10:00');

        $this->runAt('06:30');
        Http::assertNothingSent();
        $this->assertFalse((bool) $booking->fresh()->driver_details_sent);

        $this->runAt('07:30');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains($request['message'], 'Driver Name: *Somchai*'));
        $this->assertTrue((bool) $booking->fresh()->driver_details_sent);

        $this->runAt('07:35');
        Http::assertSentCount(1);
    }

    public function test_pickup_just_after_midnight_is_sent_the_evening_before(): void
    {
        Http::fake(['*' => Http::response(['success' => true])]);
        $booking = $this->booking('00:30');

        $this->runAt('22:30', '2027-01-14');

        $this->assertTrue((bool) $booking->fresh()->driver_details_sent);
    }

    public function test_old_pickups_are_left_alone(): void
    {
        Http::fake();
        $this->booking('10:00');

        $this->runAt('10:31');

        Http::assertNothingSent();
    }

    public function test_failed_send_is_not_marked_and_is_tried_again(): void
    {
        Http::fakeSequence()->push(['success' => false, 'error' => 'offline'], 500)->push(['success' => true]);
        $booking = $this->booking('10:00');

        $this->runAt('08:00');
        $this->assertFalse((bool) $booking->fresh()->driver_details_sent);

        $this->runAt('08:05');
        $this->assertTrue((bool) $booking->fresh()->driver_details_sent);
    }

    private function runAt(string $time, string $date = '2027-01-15'): void
    {
        $this->travelTo(Carbon::parse("{$date} {$time}", 'Asia/Kolkata')->utc());
        $this->artisan('bookings:send-driver-details')->assertSuccessful();
    }

    private function booking(string $pickupTime): TransferBooking
    {
        return TransferBooking::create([
            'booking_ref' => 'TRF-TEST0001', 'travel_date' => '2027-01-15', 'pickup_time' => $pickupTime, 'passengers' => 1,
            'customer_name' => 'Asha', 'customer_email' => 'asha@example.test', 'customer_phone' => '9812345678',
            'status' => 'confirmed', 'driver_name' => 'Somchai', 'vehicle_number' => 'AB 1234',
        ]);
    }
}
