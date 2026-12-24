<?php

namespace Modules\Booking\Rules;

use App\Models\TravelPackage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Modules\Booking\Services\CustomPackage\TripCatalog;

/** The one answer to "can this package be bought online?", for the booking form, the cart and the checkout. */
final class BookablePackage
{
    public const MESSAGE = 'This package cannot be booked online.';

    public static function exists(): Exists
    {
        return Rule::exists('travel_packages', 'id')
            ->where('status', 'published')
            ->where('inquiry_only', false)
            ->whereNot('slug', TripCatalog::PLACEHOLDER_SLUG);
    }

    public static function allows(TravelPackage $package): bool
    {
        return $package->status === 'published'
            && ! $package->inquiry_only
            && $package->slug !== TripCatalog::PLACEHOLDER_SLUG;
    }
}
