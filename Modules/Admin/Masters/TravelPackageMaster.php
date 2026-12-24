<?php

namespace Modules\Admin\Masters;

use App\Models\TradingCountry;
use App\Models\TravelPackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Actions\SaveTravelPackage;
use Modules\Admin\Services\ListPriceCalculator;
use Modules\Admin\Support\SlugMaker;
use Modules\Shared\MasterData\Column;

/** Packages and activities share a table. Photos, taxes, itinerary and options stay on the edit page. */
abstract class TravelPackageMaster extends AdminMaster
{
    public function __construct(
        SlugMaker $slugs,
        private readonly SaveTravelPackage $savePackage,
        private readonly ListPriceCalculator $prices,
    ) {
        parent::__construct($slugs);
    }

    /** "package" or "activity"; also the name of the route parameter. */
    abstract public function routeParameter(): string;

    public function permission(): string
    {
        return 'packages';
    }

    public function model(): string
    {
        return TravelPackage::class;
    }

    public function query(): Builder
    {
        return parent::query()->where('type', $this->routeParameter());
    }

    public function statusColumn(): string
    {
        return 'status';
    }

    /** @return list<Column> */
    protected function commonColumns(): array
    {
        return [
            Column::text('title', 'Title'),
            Column::text('slug', 'Slug'),
            Column::text('duration', 'Duration'),
            Column::text('location', 'Location'),
            Column::lookup('trading_country_id', 'Trading Country', TradingCountry::class),
            Column::text('description', 'Overview')->input('overview'),
            Column::yesNo('inquiry_only', 'Inquiry Only'),
            Column::yesNo('featured', 'Featured'),
            ...$this->seoColumns(),
        ];
    }

    public function save(array $data, ?Model $record): void
    {
        if ($record === null) {
            $this->savePackage->handle($this->formInput($data), $this->routeParameter());

            return;
        }

        if (isset($data['trading_country_id'])) {
            $data['country'] = TradingCountry::query()->whereKey($data['trading_country_id'])->value('name');
        }

        if (array_intersect_key($data, ['base_price' => 1, 'admin_commission' => 1, 'discount' => 1]) !== []) {
            $current = $record->only(['base_price', 'admin_commission', 'discount', 'children_base_price']);
            $data = $this->prices->calculate($data + $current, null, null, null) + $data;
        }

        parent::save($this->withSlug($data, $record, 'title'), $record);
    }

    /** The form sends "featured" only when it is ticked. */
    private function formInput(array $data): array
    {
        $data['overview'] = $data['description'];

        return $data['featured'] ? $data : array_diff_key($data, ['featured' => 1]);
    }
}
