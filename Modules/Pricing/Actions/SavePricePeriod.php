<?php

namespace Modules\Pricing\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Pricing\Models\PackagePricePeriod;
use Modules\Pricing\Repositories\PackagePricePeriodRepository;

/** Used by the form, the toggle and the import, so none of them can make two active periods share a day. */
final class SavePricePeriod
{
    /** Two admins saving at once can deadlock on the overlap check; the second one then simply checks again. */
    private const ATTEMPTS = 3;

    public function __construct(private readonly PackagePricePeriodRepository $periods) {}

    /**
     * @param  array<string, mixed>  $data  checked values: all of a new period, only the changed ones of an old period
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?PackagePricePeriod $period = null): void
    {
        DB::transaction(function () use ($data, $period): void {
            $saved = ($period ? $this->periods->lock($period) : new PackagePricePeriod)->fill($data);
            $other = $saved->is_active ? $this->periods->lockOverlapping($saved) : null;

            if ($other !== null) {
                throw ValidationException::withMessages(['from_date' => sprintf(
                    'These dates overlap the active period %s to %s. Change the dates or switch that period off first.',
                    $other->from_date->format('d/m/Y'),
                    $other->to_date->format('d/m/Y'),
                )]);
            }

            $saved->save();
        }, self::ATTEMPTS);
    }
}
