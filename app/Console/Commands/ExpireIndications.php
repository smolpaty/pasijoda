<?php

namespace App\Console\Commands;

use App\Services\PickupService;
use Illuminate\Console\Command;

class ExpireIndications extends Command
{
    protected $signature = 'pickup:expire';
    protected $description = 'Expire active waiting indications that have no recent heartbeat';

    public function handle(PickupService $service): int
    {
        $this->info('Expired: ' . $service->expireIndications());
        return self::SUCCESS;
    }
}
