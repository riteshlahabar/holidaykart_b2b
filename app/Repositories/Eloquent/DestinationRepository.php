<?php

namespace App\Repositories\Eloquent;

use App\Models\Destination;
use App\Repositories\Contracts\DestinationRepositoryInterface;

class DestinationRepository implements DestinationRepositoryInterface
{
    public function all()
    {
        return Destination::latest()->get();
    }

    public function find($id)
    {
        return Destination::findOrFail($id);
    }

    public function findBySlug($slug)
    {
        return Destination::where('slug', $slug)->firstOrFail();
    }

    public function create(array $data)
    {
        return Destination::create($data);
    }

    public function update($id, array $data)
    {
        $destination = $this->find($id);
        $destination->update($data);

        return $destination;
    }

    public function delete($id)
    {
        return $this->find($id)->delete();
    }

    public function getActive()
    {
        return Destination::where('status', 'published')->latest()->get();
    }
}
