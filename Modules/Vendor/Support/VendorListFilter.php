<?php

namespace Modules\Vendor\Support;

use Modules\Vendor\Enums\VendorStatus;

/** Search, tab and sorting of the admin list. Unknown values fall back to the defaults. */
final readonly class VendorListFilter
{
    public const SORTABLE = ['business_name', 'name', 'email', 'city', 'status', 'created_at'];

    private function __construct(
        public ?VendorStatus $status,
        public string $search,
        public string $sort,
        public string $direction,
    ) {}

    /** @param array<string, mixed> $query */
    public static function fromQuery(array $query): self
    {
        $query = array_filter($query, is_string(...));
        $sort = $query['sort'] ?? '';

        return new self(
            VendorStatus::tryFrom($query['status'] ?? ''),
            mb_substr(trim($query['search'] ?? ''), 0, 100),
            in_array($sort, self::SORTABLE, true) ? $sort : 'created_at',
            ($query['direction'] ?? '') === 'asc' ? 'asc' : 'desc',
        );
    }

    /** Query string that sorts by a column, reversing it when it is already sorted. */
    public function sortLink(string $column): array
    {
        $reverse = $this->sort === $column && $this->direction === 'asc';

        return array_filter([
            'status' => $this->status?->value,
            'search' => $this->search,
            'sort' => $column,
            'direction' => $reverse ? 'desc' : 'asc',
        ]);
    }
}
