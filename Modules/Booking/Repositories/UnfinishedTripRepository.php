<?php

namespace Modules\Booking\Repositories;

use Carbon\CarbonInterface;
use Modules\Booking\Models\UnfinishedTrip;

/** One row per vendor. Every query is limited to the vendor it is called for. */
final class UnfinishedTripRepository
{
    public function findActive(int $vendorId): ?UnfinishedTrip
    {
        return UnfinishedTrip::query()->active()->where('b2b_vendor_id', $vendorId)->first();
    }

    /** @param array<string, mixed> $builderState */
    public function replace(int $vendorId, array $builderState, CarbonInterface $expiresAt): void
    {
        UnfinishedTrip::query()->updateOrCreate(
            ['b2b_vendor_id' => $vendorId],
            ['builder_state' => $builderState, 'expires_at' => $expiresAt]
        );
    }

    public function delete(int $vendorId): void
    {
        UnfinishedTrip::query()->where('b2b_vendor_id', $vendorId)->delete();
    }

    /** For the daily clean-up only: it covers all vendors. */
    public function pruneExpired(): int
    {
        return UnfinishedTrip::query()->expired()->delete();
    }
}
