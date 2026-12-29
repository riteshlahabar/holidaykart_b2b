<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\Tax;
use App\Models\TransferRoute;
use App\Models\TravelPackage;
use Modules\Booking\Repositories\UnfinishedTripRepository;
use Modules\Catalog\Contracts\TripBuilder;

final class BuilderPayload implements TripBuilder
{
    private const PAGE = '/packages?tab=customize';

    public function __construct(
        private readonly TripCatalog $catalog,
        private readonly ActivityCard $activityCard,
        private readonly TransferCard $transferCard,
        private readonly DraftRepository $drafts,
        private readonly DraftPresenter $draftPresenter,
        private readonly UnfinishedTripRepository $unfinished,
        private readonly UnfinishedTripPresenter $unfinishedPresenter,
    ) {}

    public function payload(int $vendorId, int $draftId = 0): array
    {
        $restoreSave = $this->draft($vendorId, $draftId);
        $vehicles = $this->catalog->vehicles();
        $destinations = $this->catalog->destinations();
        $activities = $this->catalog->activities()
            ->map(fn (TravelPackage $activity) => $this->activityCard->toArray($activity, $vehicles))
            ->values()
            ->all();
        $transfers = $this->catalog->transfers()
            ->map(fn (TransferRoute $route) => $this->transferCard->toArray($route))
            ->values()
            ->all();

        return [
            'destinations' => $destinations,
            'activities' => $activities,
            'transfers' => $transfers,
            'vehicles' => array_values($vehicles),
            ...$this->cities($activities, $transfers, $destinations->pluck('name')->all()),
            'customPackageTaxes' => $this->taxes(),
            ...$this->urls(),
            'loggedIn' => true,
            'restoreSave' => $restoreSave,
            'restoreUnfinished' => $restoreSave ? null : $this->unfinishedTrip($vendorId),
            'csrf' => csrf_token(),
        ];
    }

    /** @return array{activityCities: array<int, string>, transferCities: array<int, string>, cities: array<int, string>} */
    private function cities(array $activities, array $transfers, array $destinationNames): array
    {
        $activityCities = CityNames::unique(array_column($activities, 'location'))
            ?: CityNames::unique($destinationNames);

        $transferCities = CityNames::unique([
            ...$this->catalog->transferSpotCities(),
            ...array_column($transfers, 'pickup_city'),
            ...array_column($transfers, 'dropoff_city'),
        ]) ?: $activityCities;

        return [
            'activityCities' => $activityCities,
            'transferCities' => $transferCities,
            'cities' => CityNames::unique([...$activityCities, ...$transferCities]),
        ];
    }

    /** @return array<int, array{id: int, name: string, percentage: float}> */
    private function taxes(): array
    {
        return Tax::forCustomPackage()
            ->map(fn (Tax $tax) => [
                'id' => (int) $tax->id,
                'name' => (string) $tax->name,
                'percentage' => (float) $tax->percentage,
            ])
            ->values()
            ->all();
    }

    /** @return array<string, string> */
    private function urls(): array
    {
        return [
            'quoteUrl' => route('cart.quote-activity'),
            'quoteTransferUrl' => route('packages.custom.quote-transfer'),
            'startInquiryUrl' => route('packages.custom.start-inquiry'),
            'submitInquiryUrl' => route('packages.custom.submit-inquiry'),
            'saveUrl' => route('packages.custom.save'),
            'unfinishedUrl' => route('packages.custom.unfinished'),
            'builderUrl' => route('packages', ['tab' => 'customize']),
            'bookNowUrl' => route('packages.custom.book-now'),
            // Used only when the session ends while the page is open.
            'loginUrl' => route('agent.login', ['redirect' => self::PAGE]),
            'registerUrl' => route('agent.register', ['redirect' => self::PAGE]),
        ];
    }

    /** @return array<string, mixed>|null */
    private function draft(int $vendorId, int $draftId): ?array
    {
        $draft = $draftId > 0 ? $this->drafts->findActive($draftId, $vendorId) : null;

        return $draft ? $this->draftPresenter->forBuilder($draft) : null;
    }

    /** @return array{builder_state: array<string, mixed>, date_expired: bool}|null */
    private function unfinishedTrip(int $vendorId): ?array
    {
        $trip = $this->unfinished->findActive($vendorId);

        return $trip ? $this->unfinishedPresenter->forBuilder($trip) : null;
    }
}
