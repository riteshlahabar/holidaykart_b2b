<?php

namespace Modules\Catalog\View;

use App\Repositories\Contracts\DestinationRepositoryInterface;
use Illuminate\View\View;

/** Supplies the place names for Packages > Destination in the top menu. */
final class DestinationMenuComposer
{
    public function __construct(private readonly DestinationRepositoryInterface $destinations) {}

    public function compose(View $view): void
    {
        $view->with('menuPlaces', $this->destinations->getActive()->pluck('name'));
    }
}
