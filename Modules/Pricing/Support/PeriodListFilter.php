<?php

namespace Modules\Pricing\Support;

use Carbon\CarbonImmutable;

/** Search and sorting of the admin list. Unknown values fall back to the defaults. */
final readonly class PeriodListFilter
{
    public const SORTABLE = ['from_date', 'to_date', 'percentage', 'is_active'];

    private function __construct(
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
            mb_substr(trim($query['search'] ?? ''), 0, 100),
            in_array($sort, self::SORTABLE, true) ? $sort : 'from_date',
            ($query['direction'] ?? '') === 'asc' ? 'asc' : 'desc',
        );
    }

    /** The searched day as Y-m-d, or null when the search is not a full dd/mm/yyyy date. */
    public function date(): ?string
    {
        return CarbonImmutable::hasFormat($this->search, 'd/m/Y')
            ? CarbonImmutable::createFromFormat('!d/m/Y', $this->search)->toDateString()
            : null;
    }

    /** The searched percentage, also when typed as "+10%". */
    public function percentage(): ?float
    {
        $number = trim(rtrim($this->search, '% '));

        return is_numeric($number) ? (float) $number : null;
    }

    /** Query string that sorts by a column, reversing it when it is already sorted. */
    public function sortLink(string $column): array
    {
        $reverse = $this->sort === $column && $this->direction === 'asc';

        return array_filter([
            'search' => $this->search,
            'sort' => $column,
            'direction' => $reverse ? 'desc' : 'asc',
        ]);
    }
}
