<?php

namespace Modules\Transfer\Repositories;

use App\Models\TransferRoute;
use App\Models\TransferSpot;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Transfer\Support\EndpointNames;

final class TransferRouteRepository
{
    /** Every word of the keyword must appear in the title, an endpoint or the category. */
    public function search(string $keyword = ''): Collection
    {
        $query = $this->active()->with('tradingCountry');

        foreach (preg_split('/\s+/u', trim($keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $query->whereAny(['title', 'pickup_label', 'dropoff_label', 'category'], 'like', "%{$word}%");
        }

        return $query->get();
    }

    public function findActive(?int $id): ?TransferRoute
    {
        return $id ? $this->active()->with(['taxes', 'tradingCountry'])->find($id) : null;
    }

    /** Matches by spot ids first, then by exact labels, then by any shared name. */
    public function findForEndpoints(?int $pickupSpotId, ?int $dropoffSpotId, string $pickupLabel, string $dropoffLabel): ?TransferRoute
    {
        return $this->findBySpots($pickupSpotId, $dropoffSpotId)
            ?? $this->findByLabels(trim($pickupLabel), trim($dropoffLabel))
            ?? $this->findByNames(
                EndpointNames::of(TransferSpot::find($pickupSpotId), $pickupLabel),
                EndpointNames::of(TransferSpot::find($dropoffSpotId), $dropoffLabel),
            );
    }

    private function findBySpots(?int $pickupSpotId, ?int $dropoffSpotId): ?TransferRoute
    {
        if (! $pickupSpotId || ! $dropoffSpotId) {
            return null;
        }

        return $this->active()->with(['taxes', 'tradingCountry'])
            ->where('pickup_spot_id', $pickupSpotId)
            ->where('dropoff_spot_id', $dropoffSpotId)
            ->first();
    }

    private function findByLabels(string $pickupLabel, string $dropoffLabel): ?TransferRoute
    {
        if ($pickupLabel === '' || $dropoffLabel === '') {
            return null;
        }

        return $this->active()->with(['taxes', 'tradingCountry'])
            ->whereRaw('LOWER(TRIM(pickup_label)) = ?', [mb_strtolower($pickupLabel)])
            ->whereRaw('LOWER(TRIM(dropoff_label)) = ?', [mb_strtolower($dropoffLabel)])
            ->first();
    }

    private function findByNames(EndpointNames $pickup, EndpointNames $dropoff): ?TransferRoute
    {
        if ($pickup->isEmpty() || $dropoff->isEmpty()) {
            return null;
        }

        return $this->active()->with(['taxes', 'tradingCountry', 'pickupSpot', 'dropoffSpot'])->get()->first(
            fn (TransferRoute $route) => $pickup->overlaps(EndpointNames::of($route->pickupSpot, $route->pickup_label))
                && $dropoff->overlaps(EndpointNames::of($route->dropoffSpot, $route->dropoff_label))
        );
    }

    private function active(): Builder
    {
        return TransferRoute::query()->active()->orderBy('sort_order')->orderBy('title');
    }
}
