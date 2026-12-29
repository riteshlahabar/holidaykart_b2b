<?php

namespace Modules\Booking\Actions\CustomPackage;

use App\Models\CustomPackageSave;
use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Booking\Services\CustomPackage\DraftRepository;
use Modules\Booking\Services\CustomPackage\TripAssembler;
use Modules\Vendor\Models\B2bVendor;

final class SaveDraft
{
    public function __construct(
        private readonly TripAssembler $assembler,
        private readonly DraftRepository $drafts,
        private readonly UnfinishedTripRepository $unfinished,
    ) {}

    /** @param array<string, mixed> $data */
    public function handle(B2bVendor $vendor, array $data): CustomPackageSave
    {
        $trip = $this->assembler->assemble($data);

        $draft = $this->drafts->create($vendor->id, [
            'title' => $trip->title(),
            'travel_date' => $trip->travelDate,
            'days' => $trip->dayCount,
            'adults' => $trip->travellers->adults,
            'children' => $trip->travellers->children,
            'infants' => $trip->travellers->infants,
            'contact_name' => $trip->contact['name'],
            'contact_email' => $trip->contact['email'],
            'contact_phone' => $trip->contact['phone'],
            'cities' => $trip->cities,
            'days_data' => $trip->daysData(),
            'builder_state' => $data['builder_state'] ?? null,
            'subtotal' => $trip->subtotal,
            'tax_amount' => $trip->tax,
            'total_amount' => $trip->total,
            'currency_code' => $trip->currencyCode,
            'currency_symbol' => $trip->currencySymbol,
        ]);
        $this->unfinished->delete($vendor->id);

        return $draft;
    }
}
