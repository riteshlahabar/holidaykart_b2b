<?php

namespace App\Support;

use App\Models\TransferRoute;
use App\Models\TransferSpot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TransferFilterOptions
{
    /**
     * @return array{
     *     pickupOptions: Collection<int, array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}>,
     *     dropoffOptions: Collection<int, array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}>,
     *     routePairs: array<string, array<int, string>>,
     *     routeIds: array<string, int>,
     *     spotsById: Collection<int, TransferSpot>
     * }
     */
    public static function forHomeFilter(): array
    {
        $empty = [
            'pickupOptions' => collect(),
            'dropoffOptions' => collect(),
            'routePairs' => [],
            'routeIds' => [],
            'spotsById' => collect(),
        ];

        if (! Schema::hasTable('transfer_spots')) {
            return $empty;
        }

        $spotsById = TransferSpot::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->keyBy('id');

        $routes = Schema::hasTable('transfer_routes')
            ? TransferRoute::active()->get([
                'id',
                'pickup_spot_id',
                'dropoff_spot_id',
                'pickup_label',
                'dropoff_label',
            ])
            : collect();

        $pickupMap = [];
        $dropoffMap = [];
        $routePairs = [];
        $routeIds = [];

        foreach ($routes as $route) {
            $pickup = self::resolveEndpoint($route->pickup_spot_id, $route->pickup_label, $spotsById);
            $dropoff = self::resolveEndpoint($route->dropoff_spot_id, $route->dropoff_label, $spotsById);

            if ($pickup === null || $dropoff === null) {
                continue;
            }

            if ($pickup['key'] === $dropoff['key']) {
                continue;
            }

            $pickupMap[$pickup['key']] = $pickup;
            $dropoffMap[$dropoff['key']] = $dropoff;

            if (! isset($routePairs[$pickup['key']])) {
                $routePairs[$pickup['key']] = [];
            }
            if (! in_array($dropoff['key'], $routePairs[$pickup['key']], true)) {
                $routePairs[$pickup['key']][] = $dropoff['key'];
            }

            $pairKey = $pickup['key'].'|'.$dropoff['key'];
            if (! isset($routeIds[$pairKey])) {
                $routeIds[$pairKey] = (int) $route->id;
            }
        }

        // Fallback: if no route endpoints resolved, show all spots so the UI is not empty.
        if ($pickupMap === [] && $dropoffMap === []) {
            foreach ($spotsById as $spot) {
                $option = self::spotOption($spot);
                $pickupMap[$option['key']] = $option;
                $dropoffMap[$option['key']] = $option;
            }
        }

        $sort = static function (array $option): array {
            return [$option['name']];
        };

        return [
            'pickupOptions' => collect($pickupMap)->sortBy($sort)->values(),
            'dropoffOptions' => collect($dropoffMap)->sortBy($sort)->values(),
            'routePairs' => $routePairs,
            'routeIds' => $routeIds,
            'spotsById' => $spotsById,
        ];
    }

    /**
     * @return array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}|null
     */
    public static function resolveEndpoint(?int $spotId, ?string $label, Collection $spotsById): ?array
    {
        if ($spotId && $spotsById->has($spotId)) {
            return self::spotOption($spotsById->get($spotId));
        }

        $label = trim((string) $label);
        if ($label === '') {
            return null;
        }

        $matchedSpot = self::matchSpotByLabel($label, $spotsById);
        if ($matchedSpot) {
            return self::spotOption($matchedSpot);
        }

        return self::labelOption($label);
    }

    public static function labelKey(string $label): string
    {
        return 'label:'.mb_strtolower(trim($label));
    }

    /**
     * @return array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}
     */
    public static function spotOption(TransferSpot $spot): array
    {
        return [
            'key' => (string) $spot->id,
            'spot_id' => (int) $spot->id,
            'custom' => null,
            'name' => $spot->name,
            'sublabel' => $spot->city ?: ucfirst((string) $spot->type),
        ];
    }

    /**
     * @return array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}
     */
    public static function labelOption(string $label): array
    {
        return [
            'key' => self::labelKey($label),
            'spot_id' => null,
            'custom' => $label,
            'name' => $label,
            'sublabel' => 'Transfer location',
        ];
    }

    public static function matchSpotByLabel(string $label, Collection $spotsById): ?TransferSpot
    {
        $needle = mb_strtolower(trim($label));
        if ($needle === '') {
            return null;
        }

        foreach ($spotsById as $spot) {
            $name = mb_strtolower(trim($spot->name));
            if ($name === $needle) {
                return $spot;
            }
        }

        foreach ($spotsById as $spot) {
            $name = mb_strtolower(trim($spot->name));
            if ($name !== '' && (str_contains($name, $needle) || str_contains($needle, $name))) {
                return $spot;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}>  $options
     * @return array{key: string, spot_id: ?int, custom: ?string, name: string, sublabel: string}|null
     */
    public static function findSelectedOption(Collection $options, ?int $spotId, ?string $custom): ?array
    {
        if ($spotId) {
            $match = $options->firstWhere('spot_id', $spotId);
            if ($match) {
                return $match;
            }
        }

        $custom = trim((string) $custom);
        if ($custom !== '') {
            $key = self::labelKey($custom);
            $match = $options->firstWhere('key', $key);
            if ($match) {
                return $match;
            }

            return self::labelOption($custom);
        }

        return null;
    }
}
