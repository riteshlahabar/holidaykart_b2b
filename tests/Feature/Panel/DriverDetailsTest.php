<?php

namespace Tests\Feature\Panel;

use App\Models\Setting;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class DriverDetailsTest extends PanelTestCase
{
    private const DRIVER = ['driver_name' => 'Som', 'driver_phone' => '9844444444', 'vehicle_number' => 'MH12AB1234'];

    public function test_saves_driver_details_and_ignores_other_fields(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor, ['driver_name' => 'Old', 'driver_details_sent' => true]);
        $transfer = $this->transferBooking($vendor);

        foreach (['package' => $package, 'transfer' => $transfer] as $type => $booking) {
            $this->put(route('agent.bookings.driver', [$type, $booking->id]), self::DRIVER + ['vendor_id' => 4, 'payment_status' => 'Paid'])
                ->assertSessionHas('success');
            $booking->refresh();
            $this->assertSame(['Som', 'MH12AB1234', null], [$booking->driver_name, $booking->vehicle_number, $booking->vendor_id]);
            $this->assertFalse((bool) $booking->driver_details_sent);
            $this->assertNotSame('Paid', $booking->payment_status);
        }

        $this->put(route('agent.bookings.driver', ['package', $package->id]), [])->assertSessionHasErrors('driver_name');
    }

    public function test_sends_saved_details_to_the_customer_signed_by_the_vendor(): void
    {
        foreach (['whatsapp_enabled' => '1', 'whatsapp_api_url' => 'https://wa.example.test', 'whatsapp_client_id' => 'c', 'whatsapp_api_key' => 'k'] as $key => $value) {
            Setting::set($key, $value);
        }
        Http::fake(['*' => Http::response(['success' => true])]);
        $booking = $this->transferBooking($this->actingAsAgent(), self::DRIVER + ['customer_whatsapp' => '9855555555']);

        $this->post(route('agent.bookings.driver.send', ['transfer', $booking->id]))->assertSessionHas('success');

        $this->assertTrue((bool) $booking->fresh()->driver_details_sent);
        Http::assertSent(fn (Request $r): bool => str_contains($r['phone'], '9855555555')
            && str_contains($r['message'], 'Som') && str_contains($r['message'], 'MH12AB1234')
            && str_contains($r['message'], 'Raj Travels') && ! str_contains($r['message'], 'HolidayKart'));
    }

    public function test_nothing_is_marked_sent_when_whatsapp_is_off_or_driver_is_missing(): void
    {
        $vendor = $this->actingAsAgent();
        $withDriver = $this->packageBooking($vendor, self::DRIVER);
        $without = $this->packageBooking($vendor);

        foreach ([$withDriver, $without] as $booking) {
            $this->post(route('agent.bookings.driver.send', ['package', $booking->id]))->assertSessionHas('error');
            $this->assertFalse((bool) $booking->fresh()->driver_details_sent);
        }
    }
}
