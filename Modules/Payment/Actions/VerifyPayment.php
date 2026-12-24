<?php

namespace Modules\Payment\Actions;

use App\Models\PaymentSession;
use Illuminate\Support\Facades\Log;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Repositories\PaymentSessionRepository;
use Modules\Payment\Support\InvalidPaymentSignature;
use Modules\Payment\Support\PaymentRejected;
use Throwable;

class VerifyPayment
{
    private const ACCEPTED_STATUSES = ['captured', 'authorized'];

    public function __construct(
        private readonly PaymentSessionRepository $sessions,
        private readonly PaymentGateway $gateway,
        private readonly FulfillPaymentSession $fulfill,
    ) {}

    /** @param  array{payment_session_uuid: string, razorpay_order_id: string, razorpay_payment_id: string, razorpay_signature: string}  $data */
    public function handle(int $vendorId, array $data): PaymentSession
    {
        $session = $this->sessions->findForVendor($data['payment_session_uuid'], $vendorId);

        if ($session->isPaid()) {
            return $session;
        }

        $this->assertSignature($session, $data);
        $this->assertPaidInFull($session, $data['razorpay_payment_id']);

        $session->update([
            'razorpay_payment_id' => $data['razorpay_payment_id'],
            'razorpay_signature' => $data['razorpay_signature'],
        ]);

        try {
            return $this->fulfill->handle($session->uuid, $vendorId);
        } catch (Throwable $e) {
            // The money is already taken, so the session stays open: reloading the page tries again.
            // Only the place of the error is logged, because a database error message contains customer details.
            Log::critical('Paid session could not be completed', [
                'session' => $session->uuid, 'error' => $e::class, 'at' => $e->getFile().':'.$e->getLine(),
            ]);

            throw new PaymentRejected(
                'Your payment was received, but the booking could not be completed. Please contact support with transaction ID '
                .$data['razorpay_payment_id'].'.'
            );
        }
    }

    /** @param  array<string, string>  $data */
    private function assertSignature(PaymentSession $session, array $data): void
    {
        try {
            // A valid payment of another session must not settle this one.
            if (! hash_equals((string) $session->razorpay_order_id, $data['razorpay_order_id'])) {
                throw new InvalidPaymentSignature('Order does not belong to this session.');
            }

            $this->gateway->verifySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
        } catch (InvalidPaymentSignature $e) {
            Log::warning('Razorpay signature rejected', ['session' => $session->uuid, 'reason' => $e->getMessage()]);

            throw new PaymentRejected('Payment verification failed. Please try again.', previous: $e);
        }
    }

    private function assertPaidInFull(PaymentSession $session, string $paymentId): void
    {
        try {
            $payment = $this->gateway->fetchPayment($paymentId);
        } catch (Throwable $e) {
            Log::error('Razorpay payment lookup failed', ['session' => $session->uuid, 'error' => $e::class]);

            throw new PaymentRejected('We could not confirm your payment yet. Please reload this page in a minute.', previous: $e);
        }

        if (! in_array($payment['status'], self::ACCEPTED_STATUSES, true)) {
            $this->fail($session);

            throw new PaymentRejected('Payment was not completed. Please try again.');
        }

        if ($payment['amount'] !== $session->amountInPaise() || $payment['order_id'] !== $session->razorpay_order_id) {
            Log::warning('Razorpay amount or order mismatch', [
                'session' => $session->uuid, 'paid' => $payment['amount'], 'expected' => $session->amountInPaise(),
            ]);
            $this->fail($session);

            throw new PaymentRejected('Payment amount mismatch. Please contact support.');
        }
    }

    private function fail(PaymentSession $session): void
    {
        PaymentSession::whereKey($session->id)
            ->where('status', '!=', PaymentSession::STATUS_PAID)
            ->update(['status' => PaymentSession::STATUS_FAILED]);
    }
}
