<?php

namespace Modules\Payment\Actions;

use App\Models\PaymentSession;
use Illuminate\Support\Facades\DB;
use Modules\Payment\Repositories\PaymentSessionRepository;

class CancelPayment
{
    public function __construct(private readonly PaymentSessionRepository $sessions) {}

    public function handle(int $vendorId, string $uuid): PaymentSession
    {
        return DB::transaction(function () use ($vendorId, $uuid) {
            $session = $this->sessions->lockForVendor($uuid, $vendorId);

            if ($session->isPending()) {
                $session->update(['status' => PaymentSession::STATUS_CANCELLED]);
            }

            return $session;
        });
    }
}
