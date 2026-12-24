<?php

namespace App\Repositories\Contracts;

interface HotelRepositoryInterface
{
    public function all();

    public function find($id);

    public function findBySlug($slug);

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);

    public function getActive();
}
