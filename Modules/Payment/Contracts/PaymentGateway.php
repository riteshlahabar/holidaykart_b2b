<?php

namespace Modules\Payment\Contracts;

use Modules\Payment\Support\InvalidPaymentSignature;

interface PaymentGateway
{
    public function isEnabled(): bool;

    public function publicKey(): string;

    /** @return array{id: string, amount: int, currency: string} */
    public function createOrder(int $amountPaise, string $receipt): array;

    /** @throws InvalidPaymentSignature */
    public function verifySignature(string $orderId, string $paymentId, string $signature): void;

    /** @return array{status: string, amount: int, order_id: string} */
    public function fetchPayment(string $paymentId): array;
}
