<?php

namespace Modules\Admin\Actions;

use App\Models\TransferRoute;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Repositories\TransferRouteRepository;
use Modules\Admin\Support\SlugMaker;

class SaveTransferRoute
{
    public function __construct(
        private readonly TransferRouteRepository $routes,
        private readonly SlugMaker $slugs,
    ) {}

    /** @param  list<int|string>  $taxIds */
    public function handle(array $data, array $taxIds, ?TransferRoute $route = null): void
    {
        $data['slug'] = $this->slugs->make(TransferRoute::class, $data['slug'] ?? null, $data['title'], $route?->id);

        DB::transaction(function () use ($data, $taxIds, $route): void {
            $saved = $route ? $this->routes->update($route, $data) : $this->routes->create($data);
            $saved->taxes()->sync($taxIds);
        });
    }
}
