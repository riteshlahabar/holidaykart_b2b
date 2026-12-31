<?php

namespace Modules\Payment\Services;

use LogicException;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Support\InvalidPaymentSignature;

/** Stands in for Razorpay while PaymentBypass is on. It never reaches Razorpay and never accepts a payment. */
class BypassGateway implements PaymentGateway
{
    public function isEnabled(): bool
    {
        return true;
    }

    public function publicKey(): string
    {
        return '';
    }

    public function createOrder(int $amountPaise, string $receipt): array
    {
        return ['id' => 'local_'.$receipt, 'amount' => $amountPaise, 'currency' => 'INR'];
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): void
    {
        throw new InvalidPaymentSignature('Razorpay is not used while the payment is skipped.');
    }

    public function fetchPayment(string $paymentId): array
    {
        throw new LogicException('Razorpay is not used while the payment is skipped.');
    }
}
