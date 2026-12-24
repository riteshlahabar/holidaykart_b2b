<?php

namespace App\Repositories\Eloquent;

use App\Models\TravelPackage;
use App\Repositories\Contracts\PackageRepositoryInterface;

class PackageRepository implements PackageRepositoryInterface
{
    public function all()
    {
        return TravelPackage::latest()->get();
    }

    public function find($id)
    {
        return TravelPackage::findOrFail($id);
    }

    public function findBySlug($slug)
    {
        return TravelPackage::where('slug', $slug)->firstOrFail();
    }

    public function create(array $data)
    {
        return TravelPackage::create($data);
    }

    public function update($id, array $data)
    {
        $package = $this->find($id);
        $package->update($data);

        return $package;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    public function getActive()
    {
        return TravelPackage::where('status', 'published')
            ->forHomepageListing()
            ->latest()
            ->get();
    }

    public function getFeatured()
    {
        return TravelPackage::where('status', 'published')
            ->where('featured', true)
            ->forHomepageListing()
            ->latest()
            ->get();
    }
}
