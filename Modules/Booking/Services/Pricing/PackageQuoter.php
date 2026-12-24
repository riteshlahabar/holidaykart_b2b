<?php

namespace Modules\Booking\Services\Pricing;

use App\Models\TravelPackage;
use App\Services\TaxCalculator;
use App\Support\PriceMarkup;
use App\Support\QuoteDisplayRounding;
use Illuminate\Validation\ValidationException;

/** Calculates the customer price of a package or activity, in the package currency. */
final class PackageQuoter
{
    public function __construct(private readonly ActivityExtrasPricer $extras) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function quote(TravelPackage $package, array $data): array
    {
        $package->loadMissing(['tradingCountry', 'taxes']);

        $guests = GuestCount::from($data);
        $selection = new ActivitySelection($package, $data);
        $rates = $this->rates($package, $selection, $guests);
        $vehicleSurcharge = $this->extras->vehicles($package, $selection);

        $tax = TaxCalculator::forPackage(
            $package,
            $rates['person_subtotal'] + $vehicleSurcharge,
            ! $selection->isTicketOnly() || (bool) $package->ticket_apply_tax,
            $data['billing_state'] ?? null,
        );

        // unit_price leaves the vehicle out, so screens can list both without counting it twice.
        $quote = QuoteDisplayRounding::apply(PriceMarkup::applyQuote([
            'unit_price' => $rates['unit_price'],
            'vehicle_surcharge' => $vehicleSurcharge,
            'subtotal' => $tax['subtotal'],
            'tax_amount' => $tax['tax_amount'],
            'tax_breakdown' => $tax['breakdown'],
            'total_price' => $tax['total'],
        ]));

        return $quote + $rates['age_rates'];
    }

    /** @return array{unit_price: float, person_subtotal: float, age_rates: array<string, bool|float>} */
    private function rates(TravelPackage $package, ActivitySelection $selection, GuestCount $guests): array
    {
        $personPrice = $package->calculateUnitPriceForPersons($guests->persons, $guests->adults, $guests->children, $guests->infants);
        $serviceMode = $selection->serviceMode();

        $usesAgeRates = $personPrice === null
            && $package->isActivity()
            && ! $selection->isTicketOnly()
            && $package->hasActivityAgePricing($selection->route($serviceMode), $serviceMode);

        return $usesAgeRates
            ? $this->ageRates($package, $selection, $guests, $serviceMode)
            : $this->flatRate($package, $selection, $guests, $personPrice);
    }

    private function ageRates(TravelPackage $package, ActivitySelection $selection, GuestCount $guests, string $serviceMode): array
    {
        $route = $selection->route($serviceMode);
        $adultRate = PriceMarkup::apply($package->activityAdultSalePrice($route, $serviceMode));
        $childRate = PriceMarkup::apply($package->activityChildSalePrice($route, $serviceMode));
        $billable = $guests->billable(true);
        $adults = max(0, $guests->adults);
        $children = max(0, $guests->children);

        $subtotal = ($adults * $adultRate) + ($children * $childRate)
            + $this->extras->spots($package, $selection, $adults, $children, $billable);

        return [
            'unit_price' => $billable > 0 ? round($subtotal / $billable, 2) : $adultRate,
            'person_subtotal' => $subtotal,
            'age_rates' => [
                'uses_age_pricing' => true,
                'adult_unit_price' => round($adultRate, 2),
                'child_unit_price' => round($childRate, 2),
            ],
        ];
    }

    private function flatRate(TravelPackage $package, ActivitySelection $selection, GuestCount $guests, ?float $personPrice): array
    {
        $routePrice = $this->routePrice($package, $selection, $personPrice);
        // Group prices already carry today's price change.
        $unitPrice = $personPrice !== null ? round($routePrice, 2) : $package->withPriceChange(PriceMarkup::apply($routePrice));
        $billable = $guests->billable($package->isActivity());
        $adults = max(0, $guests->adults);
        $children = max(0, $guests->children);

        if ($adults === 0 && $children === 0) {
            $adults = max(1, $billable);
        }

        $spots = $this->extras->spots($package, $selection, $adults, $children, $billable);
        $subtotal = ($unitPrice * $billable) + $spots;

        return [
            'unit_price' => $billable > 0 && $spots > 0 ? round($subtotal / $billable, 2) : $unitPrice,
            'person_subtotal' => $subtotal,
            'age_rates' => [],
        ];
    }

    /** Price of one person before markup and add-on spots. */
    private function routePrice(TravelPackage $package, ActivitySelection $selection, ?float $personPrice): float
    {
        if ($selection->isTicketOnly()) {
            return $package->offersTicketOnlyBooking()
                ? $package->ticketDisplayPrice()
                : throw ValidationException::withMessages([
                    'activity_booking_type' => 'Ticket-only booking is not available for this activity.',
                ]);
        }

        if ($personPrice !== null) {
            return $personPrice;
        }

        $serviceMode = $selection->serviceMode();

        if (! $package->hasActivityRoutes($serviceMode)) {
            return $serviceMode === 'pvt' && $package->offersPvt() ? $package->pvtDisplayPrice() : $package->sicDisplayPrice();
        }

        $route = $selection->route($serviceMode);

        return $route === null ? (float) $package->displayPrice($serviceMode) : $package->routeSalePrice($route, $serviceMode);
    }
}
