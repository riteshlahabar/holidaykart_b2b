<?php

namespace Modules\Booking\Services\Cart;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Modules\Shared\Contracts\PrivateDocumentStore;

/** Stores the traveller's documents privately. They are saved on the booking, never on the vendor. */
class CheckoutDocuments
{
    public const IDENTITY_FIELDS = ['passport_front', 'passport_back', 'pan_card_registration'];

    private const TRIP_FOLDERS = [
        'package' => ['air_ticket' => 'activity-tickets', 'hotel_booking' => 'activity-hotel-bookings'],
        'transfer' => ['air_ticket' => 'transfer-tickets', 'hotel_booking' => 'transfer-hotel-bookings'],
    ];

    /** @var list<string> */
    private array $stored = [];

    public function __construct(private readonly PrivateDocumentStore $store) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function identity(array $input): array
    {
        return array_map(
            fn (UploadedFile $file) => $this->put($file, 'customer-documents'),
            Arr::only($input, self::IDENTITY_FIELDS),
        );
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $form
     * @return array<string, string> only the documents that exist
     */
    public function forItem(array $item, array $form): array
    {
        $paths = [];

        foreach (self::TRIP_FOLDERS[$item['type']] as $field => $folder) {
            $file = $form[$field] ?? null;
            $paths[$field] = $file instanceof UploadedFile ? $this->put($file, $folder) : ($item[$field] ?? null);
        }

        return array_filter($paths);
    }

    /** Removes the files of a checkout that failed, so no passport is left behind without a booking. */
    public function discard(): void
    {
        array_map($this->store->delete(...), $this->stored);
        $this->stored = [];
    }

    private function put(UploadedFile $file, string $folder): string
    {
        return $this->stored[] = $this->store->put($file, $folder);
    }
}
