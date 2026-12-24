<?php

namespace Tests\Feature\Admin;

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class BookingViewTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase, SeedsAdminData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRates();
        $this->actingAs($this->superAdmin());
    }

    public function test_bookings_have_no_write_routes(): void
    {
        $write = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => preg_match('#^admin/(transfer-)?bookings#', $route->uri()) && $route->methods() !== ['GET', 'HEAD']);

        $this->assertSame([], $write->map->uri()->values()->all());

        $booking = $this->packageBooking();
        $this->put("/admin/bookings/{$booking->id}", ['booking_status' => 'Cancelled'])->assertMethodNotAllowed();
        $this->delete('/admin/transfer-bookings/'.$this->transferBooking()->id)->assertMethodNotAllowed();
        $this->assertSame('Confirmed', $booking->fresh()->booking_status);
    }

    public function test_detail_pages_show_driver_details_without_any_booking_form(): void
    {
        $driver = ['driver_name' => 'Somchai', 'vehicle_number' => 'PK-1234'];

        foreach ([
            route('admin.bookings.show', $this->packageBooking($driver)),
            route('admin.transfer-bookings.show', $this->transferBooking($driver)),
        ] as $page) {
            $html = $this->get($page)->assertOk()->assertSee('Somchai')->assertSee('PK-1234')->getContent();
            $this->assertStringNotContainsString('name="driver_name"', $html);
            $this->assertStringNotContainsString('Send Message', $html);
            $this->assertDoesNotMatchRegularExpression('#<form[^>]+bookings#', $html);
        }
    }

    public function test_lists_show_and_filter_the_b2b_vendor(): void
    {
        $agent = $this->makeAgent(['business_name' => 'Raj Travels']);
        $this->packageBooking(['customer_name' => 'Agent Customer', 'b2b_vendor_id' => $agent->id]);
        $this->packageBooking(['customer_name' => 'Old Customer']);
        $this->transferBooking(['customer_name' => 'Agent Rider', 'b2b_vendor_id' => $agent->id]);
        $this->transferBooking(['customer_name' => 'Old Rider']);

        foreach (['admin.bookings.index' => ['Agent Customer', 'Old Customer'], 'admin.transfer-bookings.index' => ['Agent Rider', 'Old Rider']] as $route => [$mine, $old]) {
            $this->get(route($route))->assertSee($mine)->assertSee($old)->assertSee('Raj Travels');
            $this->get(route($route, ['b2b_vendor' => $agent->id]))->assertSee($mine)->assertDontSee($old);
            $this->get(route($route, ['b2b_vendor' => 'b2c']))->assertDontSee($mine)->assertSee($old);
            $this->get(route($route, ['search' => 'Old']))->assertDontSee($mine)->assertSee($old);
        }
    }

    public function test_inquiry_pages_show_the_vendor(): void
    {
        $inquiry = new Inquiry(['name' => 'Asha', 'email' => 'a@example.test', 'message' => 'Hello']);
        $inquiry->forceFill(['b2b_vendor_id' => $this->makeAgent(['business_name' => 'Raj Travels'])->id])->save();

        $this->get(route('admin.inquiries.index'))->assertSee('Raj Travels');
        $this->get(route('admin.inquiries.show', $inquiry))->assertSee('Raj Travels');
    }

    public function test_documents_come_only_from_the_private_store(): void
    {
        Storage::fake('local');
        $path = app(PrivateDocumentStore::class)->put(UploadedFile::fake()->image('p.jpg'), 'bookings');
        $booking = $this->packageBooking(['passport_front' => $path, 'air_ticket' => 'uploads/old.pdf', 'hotel_booking' => '../.env']);
        $transfer = $this->transferBooking(['air_ticket' => $path, 'passport_back' => $path]);

        $this->get(route('admin.bookings.document', [$booking->id, 'passport_front']))->assertOk();
        $this->get(route('admin.transfer-bookings.air-ticket', $transfer))->assertOk();
        $this->get(route('admin.transfer-bookings.document', [$transfer->id, 'passport_back']))->assertOk();

        foreach (['air_ticket', 'hotel_booking', 'passport_back', 'customer_name'] as $type) {
            $this->get(route('admin.bookings.document', [$booking->id, $type]))->assertNotFound();
        }
        $this->get(route('admin.transfer-bookings.hotel-booking', $transfer))->assertNotFound();
        $this->get(route('admin.transfer-bookings.document', [$transfer->id, 'notes']))->assertNotFound();
        $this->get(route('admin.bookings.show', $booking))->assertSee('File is not available.');

        auth('web')->logout();
        $this->get(route('admin.bookings.document', [$booking->id, 'passport_front']))->assertRedirect(route('admin.login'));
    }

    public function test_export_names_currency_and_vendor_and_blocks_formulas(): void
    {
        $this->packageBooking(['customer_name' => '=HYPERLINK("http://x")', 'b2b_vendor_id' => $this->makeAgent(['business_name' => 'Raj Travels'])->id]);

        $csv = $this->get(route('admin.bookings.export'))->assertOk()->streamedContent();

        $this->assertStringContainsString('Raj Travels', $csv);
        $this->assertStringContainsString('THB', $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
