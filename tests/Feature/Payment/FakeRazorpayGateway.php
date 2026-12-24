<?php

namespace Tests\Feature\Payment;

use Modules\Payment\Services\RazorpayGateway;

/** Replaces only the two calls that reach Razorpay. Keys and signature checks stay real. */
class FakeRazorpayGateway extends RazorpayGateway
{
    public int $ordersCreated = 0;

    public ?int $lastAmountPaise = null;

    /** @var array{status: string, amount: int, order_id: string}|null */
    public ?array $payment = null;

    public function createOrder(int $amountPaise, string $receipt): array
    {
        $this->ordersCreated++;
        $this->lastAmountPaise = $amountPaise;

        return ['id' => 'order_'.$this->ordersCreated, 'amount' => $amountPaise, 'currency' => 'INR'];
    }

    public function fetchPayment(string $paymentId): array
    {
        return $this->payment ?? throw new \RuntimeException('Razorpay is not reachable');
    }
}
