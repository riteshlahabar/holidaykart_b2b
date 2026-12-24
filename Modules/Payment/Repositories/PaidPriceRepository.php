<?php

namespace Modules\Payment\Repositories;

use App\Models\PaymentSession;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Modules\Payment\Contracts\PaidPrices;

final class PaidPriceRepository implements PaidPrices
{
    /** A session from before the vendor discount has no "price_inr"; its amount was the full price. */
    private const PRICE_SQL = "COALESCE(CAST(NULLIF(REPLACE(JSON_EXTRACT(cart_payload, '$.price_inr'), '\"', ''), 'null') AS DECIMAL(14,2)), amount)";

    public function __construct(private readonly ConnectionInterface $db) {}

    public function ofVendor(int $vendorId): Builder
    {
        return $this->db->table('payment_sessions')
            ->where('b2b_vendor_id', $vendorId)
            ->where('status', PaymentSession::STATUS_PAID)
            ->select('id')
            ->selectRaw(self::PRICE_SQL.' as price_inr');
    }
}
