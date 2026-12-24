<?php

namespace App\Repositories\Eloquent;

use App\Models\Hotel;
use App\Repositories\Contracts\HotelRepositoryInterface;

class HotelRepository implements HotelRepositoryInterface
{
    public function all()
    {
        return Hotel::latest()->get();
    }

    public function find($id)
    {
        return Hotel::findOrFail($id);
    }

    public function findBySlug($slug)
    {
        return Hotel::where('slug', $slug)->firstOrFail();
    }

    public function create(array $data)
    {
        return Hotel::create($data);
    }

    public function update($id, array $data)
    {
        $hotel = $this->find($id);
        $hotel->update($data);

        return $hotel;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    public function getActive()
    {
        return Hotel::where('status', 'published')->latest()->get();
    }
}
