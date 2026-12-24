<?php

namespace Modules\Admin\Masters;

use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Admin\Http\Requests\SupplierRequest;
use Modules\Admin\Repositories\TransferVehicleRepository;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Support\SlugMaker;
use Modules\Shared\MasterData\Column;

/** Passwords are never exported or imported. */
final class SupplierMaster extends AdminMaster
{
    public function __construct(
        SlugMaker $slugs,
        private readonly TransferVehicleRepository $vehicles,
        private readonly TravelPackageRepository $packages,
    ) {
        parent::__construct($slugs);
    }

    public function path(): string
    {
        return 'vendors';
    }

    public function permission(): string
    {
        return 'vendors';
    }

    public function model(): string
    {
        return Vendor::class;
    }

    public function formRequest(bool $editing): string
    {
        return SupplierRequest::class;
    }

    public function routeParameter(): string
    {
        return 'vendor';
    }

    public function columns(): array
    {
        return [
            Column::text('name', 'Name'),
            Column::text('email', 'Email'),
            Column::text('phone', 'Phone'),
            Column::text('whatsapp_number', 'WhatsApp Number'),
            Column::text('line_number', 'Line Number'),
            Column::choice('vendor_type', 'Type', ['Transfer' => 'transfer', 'Activity' => 'package', 'Both' => 'both']),
            Column::active(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        if ($record === null) {
            // Nobody knows this password; the admin sets a real one on the edit page.
            parent::save($data + ['password' => Str::random(40)], null);

            return;
        }

        parent::save($data, $record);

        // Vehicles and activities the supplier no longer handles are released, as on the edit page.
        if (! $record->handlesTransfer()) {
            $this->vehicles->assignToSupplier($record->id, []);
        }
        if (! $record->handlesPackage()) {
            $this->packages->assignToSupplier($record->id, []);
        }
    }
}
