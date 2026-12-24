<?php

namespace Modules\Admin\Services;

use App\Models\BlogCategory;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\Media;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\TradingCountry;
use App\Models\TransferBooking;
use App\Models\TransferRoute;
use App\Models\TransferSpot;
use App\Models\TransferVehicle;
use App\Models\TransferVehicleType;
use App\Models\TravelPackage;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;

/** Says why a record may not be deleted. Deleting it would remove or blank out rows that still point to it. */
class RecordUsage
{
    public function __construct(private readonly MediaUsage $media) {}

    /** The message for the admin, or null when the record is free to delete. */
    public function reason(Model $record): ?string
    {
        [$inUse, $message] = match (true) {
            $record instanceof TravelPackage => [
                $record->bookings()->exists(),
                'This item has bookings and cannot be deleted. Set its status to Draft instead.',
            ],
            $record instanceof Destination => [
                TravelPackage::where('location', 'like', '%'.$record->name.'%')->exists(),
                'Packages or activities use this destination. Set its status to Draft instead.',
            ],
            $record instanceof TradingCountry => [
                $record->packages()->exists() || $record->transferRoutes()->exists(),
                'Packages, activities or transfer routes are linked to this country. Make it inactive instead.',
            ],
            $record instanceof Tax => [
                $this->taxInUse($record),
                'This tax is used by packages or transfer routes. Make it inactive instead.',
            ],
            $record instanceof Coupon => [
                $record->usages()->exists(),
                'This coupon has been used and cannot be deleted. Make it inactive instead.',
            ],
            $record instanceof TransferSpot => [
                $this->spotInUse($record),
                'This spot is used by routes or bookings. Make it inactive instead.',
            ],
            $record instanceof TransferRoute => [
                TransferBooking::where('transfer_route_id', $record->id)->exists(),
                'This route has bookings and cannot be deleted. Make it inactive instead.',
            ],
            $record instanceof TransferVehicle => [
                $this->vehicleInUse($record),
                'This vehicle is used by routes, activities or bookings. Make it inactive instead.',
            ],
            $record instanceof TransferVehicleType => [
                $record->vehiclesCount() > 0,
                'Cannot delete: vehicles are using this type. Deactivate it or reassign those vehicles first.',
            ],
            $record instanceof BlogCategory => [
                $record->posts()->exists(),
                'This category has blog posts. Move or delete its posts first.',
            ],
            $record instanceof Vendor => [
                $record->bookings()->exists() || $record->packageBookings()->exists(),
                'This supplier has bookings and cannot be deleted. Make it inactive instead.',
            ],
            $record instanceof Media => [
                $this->media->isUsed($record),
                'This file is shown on the site. Choose another image there before deleting it.',
            ],
            default => [false, null],
        };

        return $inUse ? $message : null;
    }

    private function taxInUse(Tax $tax): bool
    {
        $customPackageTaxes = Setting::get('custom_package_tax_ids', []);

        return $tax->packages()->exists()
            || $tax->transferRoutes()->exists()
            || (is_array($customPackageTaxes) && in_array($tax->id, array_map('intval', $customPackageTaxes), true));
    }

    private function spotInUse(TransferSpot $spot): bool
    {
        foreach ([TransferRoute::class, TransferBooking::class] as $model) {
            if ($model::where('pickup_spot_id', $spot->id)->orWhere('dropoff_spot_id', $spot->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function vehicleInUse(TransferVehicle $vehicle): bool
    {
        if (TransferBooking::where('vehicle_id', $vehicle->id)->exists()) {
            return true;
        }

        $onRoute = TransferRoute::whereNotNull('allowed_vehicle_ids')->get(['id', 'allowed_vehicle_ids'])
            ->contains(fn (TransferRoute $route) => in_array($vehicle->id, array_map('intval', (array) $route->allowed_vehicle_ids), true));

        return $onRoute || TravelPackage::where('type', 'activity')->whereNotNull('pvt_routes')->get(['id', 'pvt_routes'])
            ->contains(fn (TravelPackage $activity) => collect($activity->pvt_routes)
                ->flatMap(fn ($route) => array_column($activity->routeActivityVehicles((array) $route), 'vehicle_id'))
                ->contains($vehicle->id));
    }
}
