<?php

namespace Modules\Payment\Actions;

use App\Models\PaymentSession;
use Modules\Payment\Contracts\StartsCartPayment;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Support\VendorCharge;

class StartCartPayment implements StartsCartPayment
{
    public function __construct(private readonly PaymentSessionRepository $sessions) {}

    public function start(int $vendorId, VendorCharge $charge, array $contact, array $lines, ?array $coupon): string
    {
        $count = count($lines);

        return $this->sessions->create($vendorId, [
            'type' => PaymentSession::TYPE_CART,
            'amount' => $charge->payable,
            'customer_name' => $contact['name'],
            'customer_email' => $contact['email'],
            'customer_phone' => $contact['phone'],
            'cart_payload' => [
                'title' => 'Cart checkout ('.$count.' item'.($count === 1 ? '' : 's').')',
                'items' => $lines,
                'coupon' => $coupon,
            ] + $charge->toPayload(),
        ])->uuid;
    }
}
