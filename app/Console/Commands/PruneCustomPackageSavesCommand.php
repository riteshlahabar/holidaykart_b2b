<?php

namespace App\Console\Commands;

use App\Models\CustomPackageSave;
use Illuminate\Console\Command;
use Modules\Booking\Repositories\UnfinishedTripRepository;

class PruneCustomPackageSavesCommand extends Command
{
    protected $signature = 'custom-packages:prune';

    protected $description = 'Delete custom package saves and unfinished trips that are older than 7 days.';

    public function handle(UnfinishedTripRepository $unfinished): int
    {
        $deleted = CustomPackageSave::pruneExpired();
        $this->info("Removed {$deleted} expired custom package save(s).");

        $trips = $unfinished->pruneExpired();
        $this->info("Removed {$trips} expired unfinished trip(s).");

        return self::SUCCESS;
    }
}
