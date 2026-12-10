<?php

namespace App\Console\Commands;

use App\Services\PickupService;
use Illuminate\Console\Command;

class PurgeOldIndications extends Command
{
    protected $signature = 'pickup:purge';
    protected $description = 'Retention cleanup: old finished indications, passenger tracks after the pickup is decided, old GPS trail';

    public function handle(PickupService $service): int
    {
        $this->info('Purged: ' . $service->purgeOld());
        return self::SUCCESS;
    }
}
