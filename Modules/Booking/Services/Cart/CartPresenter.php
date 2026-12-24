<?php

namespace Modules\Booking\Services\Cart;

use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;
use App\Support\CurrencyFormatter;
use Modules\Booking\Services\Pricing\ActivitySelection;

/** Refreshes stored cart items with the current catalog details: currency, taxes, discount, labels and package prices. */
class CartPresenter
{
    public function __construct(
        private readonly CartStore $store,
        private readonly CartCatalog $catalog,
        private readonly ActivityItemDescriber $describer,
        private readonly ActivityCatalogBuilder $catalogs,
        private readonly CartPricing $pricing,
        private readonly CartSummary $summary,
    ) {}

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        $items = $this->store->items();
        $packages = $this->catalog->packagesFor($items);
        $routes = $this->catalog->routesFor($items);

        return array_map(fn (array $item) => $item['type'] === 'transfer'
            ? $this->transfer($item, $routes->get($item['transfer_route_id'] ?? null))
            : $this->package($item, $packages->get($item['package_id'] ?? null)), $items);
    }

    /** @return array<string, mixed> data of the cart page */
    public function page(): array
    {
        $items = $this->items();
        $this->store->replace($items);
        $hasActivities = collect($items)->contains(fn (array $item) => ! empty($item['is_activity']));

        return [
            'cart' => $items,
            'summary' => $this->summary->of($items),
            'guestContact' => $this->store->contact(),
            'activityCatalogs' => $this->catalogs->forItems($items, $this->catalog->packagesFor($items)),
            'activityVehicles' => $hasActivities ? TransferVehicle::forActivityBooking() : collect(),
            'vehicleTypesMap' => TransferVehicle::types(),
        ];
    }

    private function package(array $item, ?TravelPackage $package): array
    {
        $item['admin_discount'] = 0.0;

        if (! $package) {
            return $item + ['currency_code' => 'INR', 'currency_symbol' => '₹'];
        }

        $item['currency_code'] = CurrencyFormatter::codeForPackage($package);
        $item['currency_symbol'] = CurrencyFormatter::forPackage($package);
        $item['is_activity'] = $package->isActivity();
        $item['offers_both_services'] = $package->offersBothServices();
        $item['taxes_config'] = $this->catalog->activeTaxes($package);
        $item['activity_service_mode'] = $this->describer->serviceMode($package, $item['activity_service_mode'] ?? null);

        if ($item['offers_both_services']) {
            $item['sic_price'] = $package->displayPrice('sic');
            $item['pvt_price'] = $package->displayPrice('pvt');
        }

        $item['admin_discount'] = $this->unitDiscount($package, $item) * (int) $item['persons'];

        // A package price can change by date while it waits in the cart. The page shows what checkout will charge.
        return $package->isActivity()
            ? $this->describer->describe($package, $item)
            : $this->pricing->package($package, $item);
    }

    private function unitDiscount(TravelPackage $package, array $item): float
    {
        if (! $package->isActivity()) {
            return (float) $package->discount;
        }

        $mode = $item['activity_service_mode'];
        $route = $mode ? (new ActivitySelection($package, $item))->route($mode) : null;

        return (float) ($route['discount'] ?? 0);
    }

    private function transfer(array $item, ?TransferRoute $route): array
    {
        $item['currency_code'] = $route?->currencyCode() ?? 'THB';
        $item['currency_symbol'] = $route?->currencySymbol() ?? '฿';
        $item['admin_discount'] = 0.0;

        if ($route) {
            $item['taxes_config'] = $this->catalog->activeTaxes($route);
            $item['admin_discount'] = $this->transferDiscount($route, $item['vehicle_selection'] ?? []);
        }

        return $item;
    }

    /** @param  array<string, int>  $mix */
    private function transferDiscount(TransferRoute $route, array $mix): float
    {
        if ($mix === []) {
            return (float) $route->discount;
        }

        $options = collect(TransferVehicle::transportTypeOptions())->keyBy('type');

        return (float) collect($mix)->sum(fn ($quantity, $type) => isset($options[$type])
            ? $route->vehicleBreakdownFor((int) $options[$type]['vehicle_id'])['discount'] * (int) $quantity
            : 0);
    }
}
