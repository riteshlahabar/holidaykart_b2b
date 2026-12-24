<?php

namespace Modules\Admin\Masters;

use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Http\Requests\ActivityRequest;
use Modules\Shared\MasterData\Column;

/** An activity's prices come from its SIC and PVT routes, which only the edit page can enter. */
final class ActivityMaster extends TravelPackageMaster
{
    public function path(): string
    {
        return 'activities';
    }

    public function formRequest(bool $editing): string
    {
        return ActivityRequest::class;
    }

    public function routeParameter(): string
    {
        return 'activity';
    }

    public function columns(): array
    {
        return [
            ...$this->commonColumns(),
            Column::integer('sort_order', 'Sort Order')->default(0),
            Column::info('discount_price', 'Sale Price'),
            Column::published(),
        ];
    }

    public function whyNotOn(?Model $record): ?string
    {
        $isReady = $record !== null
            && ((float) $record->discount_price > 0 || (float) $record->price > 0 || $record->sic_routes || $record->pvt_routes || $record->offers_ticket_only);

        return $isReady ? null : 'Add the routes and prices of this activity on its edit page before publishing it. Until then its status must be Draft.';
    }
}
