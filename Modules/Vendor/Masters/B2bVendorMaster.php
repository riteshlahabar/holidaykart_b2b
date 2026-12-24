<?php

namespace Modules\Vendor\Masters;

use Illuminate\Database\Eloquent\Model;
use Modules\Shared\MasterData\Column;
use Modules\Shared\MasterData\Master;
use Modules\Vendor\Actions\SendPasswordLink;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Http\Requests\Admin\StoreVendorRequest;
use Modules\Vendor\Http\Requests\Admin\UpdateVendorRequest;
use Modules\Vendor\Models\B2bVendor;

/** Travel agents. Approval stays on the vendor's page, so an import never changes the status of an existing vendor. */
final class B2bVendorMaster extends Master
{
    public function path(): string
    {
        return 'b2b-vendors';
    }

    public function permission(): string
    {
        return 'b2b_vendors';
    }

    public function model(): string
    {
        return B2bVendor::class;
    }

    public function formRequest(bool $editing): string
    {
        return $editing ? UpdateVendorRequest::class : StoreVendorRequest::class;
    }

    public function routeParameter(): string
    {
        return 'b2b_vendor';
    }

    /** The vendor list has its own toggle. */
    public function hasToggle(): bool
    {
        return false;
    }

    public function columns(): array
    {
        return [
            Column::text('business_name', 'Business Name'),
            Column::text('name', 'Contact Person'),
            Column::text('phone', 'Mobile'),
            Column::text('email', 'Email'),
            Column::text('pan_number', 'PAN'),
            Column::text('gst_number', 'GST Number'),
            Column::text('address', 'Address'),
            Column::text('area', 'Area/Locality'),
            Column::text('city', 'City/Village'),
            Column::text('landmark', 'Landmark'),
            Column::text('district', 'District'),
            Column::text('state', 'State'),
            Column::text('pincode', 'Pincode'),
            Column::number('discount_percent', 'Vendor Discount %')->default(0),
            Column::info('status', 'Status'),
            Column::info('is_active', 'Active'),
            Column::info('created_at', 'Joined'),
        ];
    }

    /** A new vendor is approved at once and gets the password link by email, as with "Add Vendor". */
    public function save(array $data, ?Model $record): void
    {
        if ($record !== null) {
            parent::save($data, $record);

            return;
        }

        parent::save($data + ['status' => VendorStatus::Approved, 'is_active' => true, 'approved_at' => now()], null);

        // On the queue and after the whole file is saved: many emails are slow, and a rejected file must send none.
        $email = $data['email'];
        dispatch(static fn () => app(SendPasswordLink::class)->handle($email))->afterCommit();
    }
}
