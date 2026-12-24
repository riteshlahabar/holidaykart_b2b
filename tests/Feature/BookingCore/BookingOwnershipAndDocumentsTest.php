<?php

namespace Tests\Feature\BookingCore;

use App\Models\Booking;
use App\Models\TransferBooking;
use App\Services\BookingService;
use App\Services\TransferBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Booking\Support\CustomerDocuments;
use Tests\Concerns\ActsAsAgent;
use Tests\TestCase;

class BookingOwnershipAndDocumentsTest extends TestCase
{
    use ActsAsAgent, RefreshDatabase;

    private const CUSTOMER = ['customer_name' => 'Asha', 'travel_date' => '2027-01-15'];

    public function test_logged_in_vendor_owns_the_booking_whatever_the_input_says(): void
    {
        $vendor = $this->actingAsAgent();
        $other = $this->makeAgent();

        $this->assertSame($vendor->id, $this->packageBooking(['b2b_vendor_id' => $other->id])->b2b_vendor_id);
        $this->assertSame($vendor->id, $this->transferBooking(['b2b_vendor_id' => $other->id])->b2b_vendor_id);
    }

    public function test_points_no_longer_change_the_price(): void
    {
        $this->actingAsAgent();

        $this->assertSame('500.00', $this->packageBooking(['is_custom' => true, 'custom_price' => 500, 'points_redeemed' => 100])->total_amount);
        $this->assertSame('500.00', $this->transferBooking(['quoted_price' => 500, 'points_redeemed' => 100])->quoted_price);
    }

    public function test_uploads_are_private_and_named_by_their_real_type(): void
    {
        Storage::fake('local');

        $path = TransferBookingService::storeCustomerDocument(UploadedFile::fake()->image('passport.php.jpg'));
        $ticket = TransferBookingService::storeAirTicket(UploadedFile::fake()->image('ticket.png'));

        $this->assertMatchesRegularExpression('#^documents/customer-documents/[0-9a-f]{40}\.jpg$#', $path);
        $this->assertMatchesRegularExpression('#^documents/transfer-tickets/[0-9a-f]{40}\.png$#', $ticket);
        $this->assertSame(Storage::disk('local')->path($path), TransferBookingService::resolveStoredDocumentPath($path));

        // A real file, because a fake one reports its type from the name.
        $script = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($script, '<?php echo 1;');

        $this->expectException(\InvalidArgumentException::class);
        TransferBookingService::storeCustomerDocument(new UploadedFile($script, 'passport.jpg', 'image/jpeg', null, true));
    }

    public function test_unsafe_or_missing_paths_resolve_to_null(): void
    {
        $documents = app(CustomerDocuments::class);

        foreach ([null, '', 'uploads/customer-documents/not-copied.jpg', 'https://example.test/a.jpg', '../.env', 'uploads/../index.php', 'documents/../../.env', 'uploads/../../public/favicon.png'] as $path) {
            $this->assertNull($documents->path($path), (string) $path);
        }
    }

    public function test_models_never_return_a_public_url(): void
    {
        Storage::fake('local');
        $path = TransferBookingService::storeCustomerDocument(UploadedFile::fake()->image('a.jpg'));
        $booking = (new Booking)->forceFill(['id' => 7, 'passport_front' => $path, 'air_ticket' => 'uploads/gone.jpg', 'hotel_booking' => 'https://example.test/h.pdf']);
        $transfer = (new TransferBooking)->forceFill(['id' => 8, 'air_ticket' => $path, 'hotel_booking' => 'uploads/gone.jpg']);

        $this->assertSame(route('admin.bookings.document', [7, 'passport_front']), $booking->documentUrl($booking->passport_front));
        $this->assertSame('', $booking->documentUrl($booking->air_ticket));
        $this->assertSame('', $booking->documentUrl($booking->hotel_booking));
        $this->assertSame(route('admin.transfer-bookings.air-ticket', 8), $transfer->airTicketUrl());
        $this->assertNull($transfer->hotelBookingUrl());
    }

    private function packageBooking(array $data): Booking
    {
        return app(BookingService::class)->createBooking($data + self::CUSTOMER + [
            'package_id' => (new PriceScenarios)->all()['package 2 pax'][0]->id, 'persons' => 2, 'email' => 'a@example.test', 'phone' => '',
        ]);
    }

    private function transferBooking(array $data): TransferBooking
    {
        return app(TransferBookingService::class)->create($data + self::CUSTOMER + [
            'passengers' => 2, 'customer_email' => 'a@example.test', 'customer_phone' => '',
        ]);
    }
}
