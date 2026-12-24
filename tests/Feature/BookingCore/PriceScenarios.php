<?php

namespace Tests\Feature\BookingCore;

use App\Models\Tax;
use App\Models\TransferVehicle;
use App\Models\TravelPackage;

/** Products and selections used to prove that prices stay equal to the B2C prices. */
final class PriceScenarios
{
    private const SPOTS = [
        ['name' => 'Coral Island', 'price' => 333.33, 'child_price' => 150],
        ['name' => 'Big Buddha', 'price' => 99.99],
    ];

    /** @var array<string, TravelPackage> */
    private array $products = [];

    public function __construct()
    {
        foreach ([['Sedan One', 'sedan', 3, null], ['Van One', 'van', 12, 9]] as [$name, $type, $capacity, $activityCapacity]) {
            TransferVehicle::create([
                'name' => $name, 'vehicle_type' => $type, 'capacity' => $capacity, 'price' => 1000,
                'is_active' => true, 'available_for_activity' => true, 'activity_capacity' => $activityCapacity,
            ]);
        }

        $this->products = [
            'package' => $this->product('package', ['discount_price' => 12345.67, 'person_pricing' => ['4' => ['adult' => 8000, 'child' => 4000, 'infant' => 500], '5' => 25000]]),
            'sic' => $this->product('activity', ['activity_mode' => 'sic', 'adult_base_price' => 1100, 'children_base_price' => 700, 'sic_routes' => []]),
            'both' => $this->product('activity', [
                'activity_mode' => 'both', 'offers_ticket_only' => true, 'ticket_price' => 455.55, 'ticket_apply_tax' => false,
                'sic_routes' => [$this->route(1000, 1000), $this->route(1234.56, 617.28)],
                'pvt_routes' => [$this->route(800, 800), $this->route(900, 450)],
            ]),
        ];
        $this->products['both']->taxes()->sync([$this->tax('GST', 5), $this->tax('TCS', 2.5)]);
        $this->products['package']->taxes()->sync([$this->tax('CGST', 9), $this->tax('SGST', 9), $this->tax('IGST', 18)]);
    }

    /** @return array<string, array{0: TravelPackage, 1: array<string, mixed>}> */
    public function all(): array
    {
        [$sedan, $van] = TransferVehicle::orderBy('id')->pluck('id')->all();
        $both = $this->products['both'];
        $spots = json_encode(['Coral Island', 'Big Buddha']);
        $sic = ['activity_service_mode' => 'sic'];
        $pvt = ['activity_service_mode' => 'pvt'];

        return [
            'package 2 pax' => [$this->products['package'], ['persons' => 2, 'adults' => 2]],
            'package same state' => [$this->products['package'], ['persons' => 2, 'billing_state' => 'Rajasthan']],
            'package other state' => [$this->products['package'], ['persons' => 2, 'billing_state' => 'Maharashtra']],
            'package person pricing' => [$this->products['package'], ['persons' => 4, 'adults' => 2, 'children' => 1, 'infants' => 1]],
            'package flat person pricing' => [$this->products['package'], ['persons' => 5]],
            'sic age pricing, infant free' => [$this->products['sic'], ['persons' => 4, 'adults' => 2, 'children' => 1, 'infants' => 1]],
            'sic only infants and children' => [$this->products['sic'], ['persons' => 2, 'adults' => 0, 'children' => 1, 'infants' => 1]],
            'sic route flat price' => [$both, $sic + ['persons' => 3, 'adults' => 2, 'children' => 1, 'activity_route_index' => 0]],
            'sic route age price with spots' => [$both, $sic + ['persons' => 3, 'adults' => 2, 'children' => 1, 'activity_route_index' => 1, 'activity_spots' => $spots, 'billing_state' => 'Rajasthan']],
            'sic flat price with spots' => [$both, $sic + ['persons' => 3, 'adults' => 2, 'children' => 1, 'activity_spots' => ['Coral Island'], 'billing_state' => 'Goa']],
            'sic spots without age split' => [$both, $sic + ['persons' => 2, 'adults' => 0, 'children' => 0, 'activity_spots' => ['Big Buddha']]],
            'sic unknown route' => [$both, $sic + ['persons' => 2, 'activity_route_index' => 9]],
            'sic ignores vehicles' => [$both, $sic + ['persons' => 2, 'activity_vehicle_selection' => [$van => 2]]],
            'pvt flat price, mixed vehicles' => [$both, $pvt + ['persons' => 5, 'adults' => 4, 'children' => 1, 'activity_vehicle_selection' => [$sedan => 2, $van => 1]]],
            'pvt age price, vehicle id and quantity' => [$both, $pvt + ['persons' => 3, 'adults' => 2, 'children' => 1, 'activity_route_index' => 1, 'activity_vehicle_id' => $van, 'activity_vehicle_qty' => 2, 'activity_spots' => $spots]],
            'pvt zero quantities fall back to vehicle id' => [$both, $pvt + ['persons' => 1, 'activity_vehicle_selection' => '{"1":0}', 'activity_vehicle_id' => $sedan]],
            'pvt without vehicle' => [$both, $pvt + ['persons' => 2]],
            'ticket only, no tax' => [$both, ['persons' => 3, 'adults' => 2, 'infants' => 1, 'activity_booking_type' => 'ticket_only', 'activity_vehicle_id' => $van]],
            'defaults' => [$this->products['sic'], []],
        ];
    }

    private function product(string $type, array $attributes): TravelPackage
    {
        static $n = 0;
        $n++;

        return TravelPackage::create($attributes + [
            'title' => "Product {$n}", 'slug' => "product-{$n}", 'type' => $type, 'duration' => '1 day',
            'location' => 'Phuket', 'country' => 'Thailand', 'status' => 'published',
            'price' => 1000, 'discount_price' => 990, 'base_price' => 900, 'admin_commission' => 100, 'discount' => 10,
        ]);
    }

    private function route(float $adult, float $child): array
    {
        return [
            'title' => "Route {$adult}", 'from' => 'Hotel', 'to' => 'Pier', 'adult_base_price' => $adult, 'children_base_price' => $child,
            'admin_commission' => 75, 'discount' => 25, 'spots' => self::SPOTS,
            'activity_vehicles' => [['vehicle_id' => 1, 'price' => 1888], ['vehicle_id' => 2, 'price' => 2999.5]],
        ];
    }

    private function tax(string $name, float $percentage): int
    {
        return Tax::create(['name' => $name, 'percentage' => $percentage, 'is_active' => true])->id;
    }
}
