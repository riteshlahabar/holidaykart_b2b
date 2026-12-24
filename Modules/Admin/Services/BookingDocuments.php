<?php

namespace Modules\Admin\Services;

use App\Models\Booking;
use App\Models\TransferBooking;
use Illuminate\Support\Str;
use Modules\Shared\Contracts\PrivateDocumentStore;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Customer files of a booking. Only these columns can be opened, and only from the private store. */
class BookingDocuments
{
    public const LABELS = [
        'air_ticket' => 'Air ticket',
        'hotel_booking' => 'Hotel booking',
        'passport_front' => 'Passport Front',
        'passport_back' => 'Passport Back',
        'pan_card_registration' => 'PAN Card Registration',
    ];

    public function __construct(private readonly PrivateDocumentStore $store) {}

    public function response(Booking|TransferBooking $booking, string $type): StreamedResponse
    {
        $path = isset(self::LABELS[$type]) ? $booking->getAttribute($type) : null;

        abort_unless($this->store->exists($path), 404);

        return $this->store->response($path);
    }

    /** @return list<array{label: string, url: ?string, kind: string}> */
    public function list(Booking|TransferBooking $booking): array
    {
        $documents = [];

        foreach (self::LABELS as $type => $label) {
            $path = $booking->getAttribute($type);

            if ($path) {
                $documents[] = [
                    'label' => $label,
                    'url' => $this->store->exists($path) ? $this->url($booking, $type) : null,
                    'kind' => Str::lower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : 'image',
                ];
            }
        }

        return $documents;
    }

    private function url(Booking|TransferBooking $booking, string $type): string
    {
        return $booking instanceof Booking
            ? route('admin.bookings.document', [$booking->id, $type])
            : route('admin.transfer-bookings.document', [$booking->id, $type]);
    }
}
