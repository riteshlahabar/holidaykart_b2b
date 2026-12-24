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
        $vendorId = $this->auth->guard('agent')->id();

        if ($vendorId !== null) {
            $data['b2b_vendor_id'] = $vendorId;
        }

        return $data;
    }
}
