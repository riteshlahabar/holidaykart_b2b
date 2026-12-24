<?php

namespace Tests\Feature\Transfer;

use App\Models\Tax;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferVehicle;
use Illuminate\Http\UploadedFile;

trait BooksTransfers
{
    protected TransferVehicle $etios;

    protected TransferVehicle $dzire;

    protected TransferVehicle $van;

    protected TransferRoute $route;

    protected function seedCatalog(): void
    {
        $this->etios = $this->vehicle('Etios', 'sedan', 3, 1200);
        $this->dzire = $this->vehicle('Dzire', 'sedan', 4, 1000);
        $this->van = $this->vehicle('Commuter', 'van', 12, 3500);

        $this->route = TransferRoute::create([
            'title' => 'BKK to Pattaya', 'price' => 900, 'category' => 'arrival', 'is_active' => true,
            'pickup_label' => 'BKK Airport', 'dropoff_label' => 'Pattaya City',
            'allowed_vehicle_ids' => [$this->etios->id, $this->dzire->id, $this->van->id],
            'vehicle_prices' => [$this->etios->id => ['base_price' => 1100, 'admin_commission' => 150, 'discount' => 0, 'price' => 1250.5], $this->van->id => 4000],
        ]);
        $this->route->taxes()->sync([Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true])->id]);
    }

    protected function vehicle(string $name, string $type, int $capacity, float $price): TransferVehicle
    {
        return TransferVehicle::create(['name' => $name, 'vehicle_type' => $type, 'capacity' => $capacity, 'price' => $price, 'is_active' => true]);
    }

    protected function payload(array $overrides = []): array
    {
        return $overrides + [
            'transfer_route_id' => $this->route->id, 'pickup_custom' => 'BKK Airport', 'dropoff_custom' => 'Pattaya City',
            'travel_date' => now()->addDays(5)->toDateString(), 'pickup_time' => '10:00', 'flight_number' => 'AI 332', 'hotel_name' => 'Hilton',
            'passengers' => 2, 'adults' => 2, 'children' => 0, 'infants' => 0, 'vehicles_by_id' => [$this->etios->id => 1],
            'air_ticket' => UploadedFile::fake()->image('ticket.jpg'), 'booking_for_other' => 1,
            'customer_name' => 'Asha Rao', 'customer_email' => 'asha@example.test', 'customer_phone' => '9812345678',
        ];
    }

    protected function book(array $overrides = []): TransferBooking
    {
        $this->post(route('transfer.submit'), $this->payload($overrides))->assertSessionHasNoErrors()->assertRedirect();

        return TransferBooking::latest('id')->firstOrFail();
    }
}
