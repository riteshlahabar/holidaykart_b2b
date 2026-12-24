<?php

namespace Modules\Admin\Actions;

use Illuminate\Database\Eloquent\Model;
use Modules\Admin\Exceptions\RecordInUse;
use Modules\Admin\Services\RecordUsage;

class DeleteRecord
{
    public function __construct(private readonly RecordUsage $usage) {}

    /** @throws RecordInUse */
    public function handle(Model $record): void
    {
        $reason = $this->usage->reason($record);

        if ($reason !== null) {
            throw new RecordInUse($reason);
        }

        $record->delete();
    }
}
