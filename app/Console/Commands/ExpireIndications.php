<?php

namespace App\Console\Commands;

use App\Services\PickupService;
use Illuminate\Console\Command;

class ExpireIndications extends Command
{
    protected $signature = 'pickup:expire';
    protected $description = 'Expire active waiting indications past the activity window (cleanup only: every read also checks it)';

    public function handle(PickupService $service): int
    {
        $this->info('Expired: ' . $service->expireIndications());
        return self::SUCCESS;
    }
}
