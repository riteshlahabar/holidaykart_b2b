<?php

namespace Modules\Booking\Services\CustomPackage;

use App\Models\CustomPackageSave;

/** Saved trips. Every lookup is limited to the vendor who saved it and to the 7 day validity. */
final class DraftRepository
{
    public function findActive(int $id, int $vendorId): ?CustomPackageSave
    {
        return CustomPackageSave::query()
            ->active()
            ->where('b2b_vendor_id', $vendorId)
            ->whereKey($id)
            ->first();
    }

    /** @param array<string, mixed> $attributes */
    public function create(int $vendorId, array $attributes): CustomPackageSave
    {
        CustomPackageSave::pruneExpired();

        $draft = new CustomPackageSave($attributes);
        $draft->expires_at = now()->addDays(CustomPackageSave::VALID_DAYS);
        $draft->b2bVendor()->associate($vendorId);
        $draft->save();

        return $draft;
    }
}
