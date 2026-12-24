<?php

namespace Modules\Payment\Services;

use App\Models\Setting;
use InvalidArgumentException;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Support\InvalidPaymentSignature;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

class RazorpayGateway implements PaymentGateway
{
    private const MINIMUM_PAISE = 100;

    public function isEnabled(): bool
    {
        if (! (bool) Setting::get('razorpay_enabled', false)) {
            return false;
        }

        [$key, $secret] = $this->credentials();

        return $key !== '' && $secret !== '';
    }

    public function publicKey(): string
    {
        return $this->credentials()[0];
    }

    public function createOrder(int $amountPaise, string $receipt): array
    {
        if ($amountPaise < self::MINIMUM_PAISE) {
            throw new InvalidArgumentException('Minimum Razorpay amount is ₹1.00');
        }

        $order = $this->api()->order->create([
            'receipt' => $receipt,
            'amount' => $amountPaise,
            'currency' => 'INR',
            'payment_capture' => 1,
        ]);

        return [
            'id' => (string) $order['id'],
            'amount' => (int) $order['amount'],
            'currency' => (string) $order['currency'],
        ];
    }

    public function verifySignature(string $orderId, string $paymentId, string $signature): void
    {
        try {
            $this->api()->utility->verifyPaymentSignature([
                'razorpay_order_id' => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature' => $signature,
            ]);
        } catch (SignatureVerificationError $e) {
            throw new InvalidPaymentSignature('Razorpay signature does not match.', previous: $e);
        }
    }

    public function fetchPayment(string $paymentId): array
    {
        $payment = $this->api()->payment->fetch($paymentId);

        return [
            'status' => (string) ($payment['status'] ?? ''),
            'amount' => (int) ($payment['amount'] ?? 0),
            'order_id' => (string) ($payment['order_id'] ?? ''),
        ];
    }

    private function api(): Api
    {
        return new Api(...$this->credentials());
    }

    /** @return array{0: string, 1: string} key and secret of the active mode */
    private function credentials(): array
    {
        $mode = Setting::get('razorpay_mode', 'test') === 'live' ? 'live' : 'test';

        return [
            trim((string) Setting::get("razorpay_{$mode}_key", '')),
            trim((string) Setting::get("razorpay_{$mode}_secret", '')),
        ];
    }
}
