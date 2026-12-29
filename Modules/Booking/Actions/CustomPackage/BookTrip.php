<?php

namespace Modules\Booking\Actions\CustomPackage;

use App\Models\Booking;
use App\Services\BookingService;
use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Booking\Services\CustomPackage\TripAssembler;
use Modules\Booking\Services\CustomPackage\TripCatalog;
use Modules\Vendor\Models\B2bVendor;

final class BookTrip
{
    public function __construct(
        private readonly TripAssembler $assembler,
        private readonly TripCatalog $catalog,
        private readonly BookingService $bookings,
        private readonly UnfinishedTripRepository $unfinished,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(B2bVendor $vendor, array $data): Booking
    {
        $trip = $this->assembler->assemble($data);

        $booking = $this->bookings->createBooking([
            'b2b_vendor_id' => $vendor->id,
            'package_id' => $this->catalog->placeholderPackageId(),
            'travel_date' => $trip->travelDate,
            ...$trip->travellers->toArray(),
            'notes' => $trip->notes,
            'customer_name' => $trip->contact['name'],
            'email' => $trip->contact['email'],
            'phone' => $trip->contact['phone'],
            'is_custom' => true,
            'custom_price' => $trip->total,
            'activity_meta' => [
                'is_custom' => true,
                'title' => $trip->title(),
                'custom_data' => $trip->daysData(),
                'subtotal' => $trip->subtotal,
                'tax_amount' => $trip->tax,
                'currency_code' => $trip->currencyCode,
                'currency_symbol' => $trip->currencySymbol,
            ],
        ]);
        $this->unfinished->delete($vendor->id);

        return $booking;
    }
}
