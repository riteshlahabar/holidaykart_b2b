<?php

namespace Modules\Booking\Services\Creation;

use Illuminate\Contracts\Auth\Factory;

/** Ties a new booking to the vendor who is logged in, whatever the submitted data says. */
final class BookingOwner
{
    public function __construct(private readonly Factory $auth) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function assign(array $data): array
    {
        $vendor = $this->auth->guard('agent')->user();

        if ($vendor !== null) {
            $data['b2b_vendor_id'] = $vendor->getAuthIdentifier();
            // A paid cart brings the percentage it was charged with.
            $data['b2b_discount_percent'] ??= $vendor->discount_percent;
        }

        return $data;
    }
}
