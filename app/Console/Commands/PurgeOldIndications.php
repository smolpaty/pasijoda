<?php

namespace App\Console\Commands;

use App\Services\PickupService;
use Illuminate\Console\Command;

class PurgeOldIndications extends Command
{
    protected $signature = 'pickup:purge';
    protected $description = 'Delete finished waiting indications older than the retention period';

    public function handle(PickupService $service): int
    {
        $this->info('Purged: ' . $service->purgeOld());
        return self::SUCCESS;
    }
}
