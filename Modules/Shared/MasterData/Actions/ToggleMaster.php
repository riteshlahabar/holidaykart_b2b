<?php

namespace Modules\Shared\MasterData\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Shared\MasterData\Master;

final class ToggleMaster
{
    /** @return bool whether the record is on now */
    public function handle(Master $master, int $id): bool
    {
        return DB::transaction(function () use ($master, $id): bool {
            $record = $master->query()->lockForUpdate()->findOrFail($id);
            $on = ! $master->isOn($record->getAttribute($master->statusColumn()));

            if ($on && ($reason = $master->whyNotOn($record)) !== null) {
                throw ValidationException::withMessages(['status' => $reason]);
            }

            $record->forceFill([$master->statusColumn() => $master->statusValue($on)])->save();

            return $on;
        });
    }
}
