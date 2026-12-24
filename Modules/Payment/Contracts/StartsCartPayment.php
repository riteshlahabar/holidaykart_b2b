<?php

namespace Modules\Payment\Contracts;

use Modules\Payment\Support\VendorCharge;

interface StartsCartPayment
{
    /**
     * @param  VendorCharge  $charge  in INR
     * @param  array{name: string, email: string, phone: string}  $contact
     * @param  list<array{type: string, title: string, data: array<string, mixed>}>  $lines
     * @param  array{id: int, discount: float, order_total: float}|null  $coupon
     * @return string uuid of the payment session
     */
    public function start(int $vendorId, VendorCharge $charge, array $contact, array $lines, ?array $coupon): string;
}
