<?php

namespace Modules\Vendor\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Models\B2bVendor;
use Modules\Vendor\Support\VendorListFilter;

final class VendorRepository
{
    private const PER_PAGE = 15;

    private const SEARCHED = ['business_name', 'name', 'email', 'phone', 'pan_number', 'gst_number', 'city'];

    /** Tables that keep a vendor from being deleted. */
    private const RECORD_TABLES = [
        'bookings', 'transfer_bookings', 'inquiries', 'coupon_usages', 'payment_sessions', 'custom_package_saves',
    ];

    public function paginate(VendorListFilter $filter): LengthAwarePaginator
    {
        return B2bVendor::query()
            ->when($filter->status, fn (Builder $query, VendorStatus $status) => $query->where('status', $status))
            ->when($filter->search !== '', fn (Builder $query) => $query->whereAny(self::SEARCHED, 'like', "%{$filter->search}%"))
            ->orderBy($filter->sort, $filter->direction)
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    public function pendingCount(): int
    {
        return B2bVendor::query()->where('status', VendorStatus::Pending)->count();
    }

    /** Call inside a transaction, so two admins cannot decide on the same vendor at once. */
    public function lock(B2bVendor $vendor): B2bVendor
    {
        return B2bVendor::query()->lockForUpdate()->findOrFail($vendor->getKey());
    }

    public function hasRecords(B2bVendor $vendor): bool
    {
        foreach (self::RECORD_TABLES as $table) {
            if (DB::table($table)->where('b2b_vendor_id', $vendor->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }
}
