<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;

class UnlockSettings extends Command
{
    protected $signature = 'pickup:unlock-settings';
    protected $description = 'Unlock the admin settings page (locked for the formal evaluation)';

    public function handle(): int
    {
        Setting::setLocked(false);
        $this->info('Settings unlocked.');
        return self::SUCCESS;
    }
}
