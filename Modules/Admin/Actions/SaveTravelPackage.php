<?php

namespace Modules\Admin\Actions;

use App\Models\TravelPackage;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Repositories\TravelPackageRepository;
use Modules\Admin\Services\PackageAttributes;
use Modules\Admin\Support\SlugMaker;

class SaveTravelPackage
{
    public function __construct(
        private readonly TravelPackageRepository $packages,
        private readonly PackageAttributes $attributes,
        private readonly SlugMaker $slugs,
    ) {}

    public function handle(array $input, string $type, ?TravelPackage $package = null): TravelPackage
    {
        $data = $this->attributes->build($input, $type);
        $data['slug'] = $this->slugs->make(TravelPackage::class, $input['slug'] ?? null, $input['title'], $package?->id);

        return DB::transaction(function () use ($data, $input, $package): TravelPackage {
            $saved = $package ? $this->packages->update($package, $data) : $this->packages->create($data);
            $saved->taxes()->sync($input['tax_ids'] ?? []);

            return $saved;
        });
    }
}
