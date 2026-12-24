<?php

namespace Modules\Admin\Support;

use Illuminate\Database\Eloquent\Builder;

/** Validated search options of the admin booking lists. */
final readonly class BookingFilter
{
    /** Rows copied from the B2C site, which have no B2B vendor. */
    public const B2C = 'b2c';

    public function __construct(
        public ?string $search = null,
        public ?string $status = null,
        public ?string $vendor = null,
        public ?int $packageId = null,
    ) {}

    public static function fromArray(array $input): self
    {
        return new self(
            $input['search'] ?? null,
            $input['status'] ?? null,
            $input['b2b_vendor'] ?? null,
            isset($input['package_id']) ? (int) $input['package_id'] : null,
        );
    }

    /** @param  list<string>  $searchColumns */
    public function apply(Builder $query, string $statusColumn, array $searchColumns): Builder
    {
        return $query
            ->when($this->search, fn (Builder $q, string $term) => $q->whereAny($searchColumns, 'like', '%'.$term.'%'))
            ->when($this->status, fn (Builder $q, string $status) => $q->whereIn($statusColumn, [$status, ucfirst($status)]))
            ->when($this->vendor === self::B2C, fn (Builder $q) => $q->whereNull('b2b_vendor_id'))
            ->when($this->vendor && $this->vendor !== self::B2C, fn (Builder $q) => $q->where('b2b_vendor_id', (int) $this->vendor));
    }
}
