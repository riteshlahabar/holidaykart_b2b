<?php

namespace App\Console\Commands;

use App\Models\CustomPackageSave;
use Illuminate\Console\Command;

class PruneCustomPackageSavesCommand extends Command
{
    protected $signature = 'custom-packages:prune';

    protected $description = 'Delete custom package saves that are older than 7 days.';

    public function handle(): int
    {
        $deleted = CustomPackageSave::pruneExpired();
        $this->info("Removed {$deleted} expired custom package save(s).");

        return self::SUCCESS;
    }
}
