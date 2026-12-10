<?php

namespace App\Console\Commands;

use App\Models\PassengerTrack;
use App\Models\User;
use App\Models\WaitingIndication;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AnonymizePassengers extends Command
{
    protected $signature = 'pickup:anonymize-passengers {--force : do not ask}';
    protected $description = 'After the study: remove personal data of passenger accounts and all guest tokens and passenger tracks';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Remove names, e-mails and tokens of all passengers? This cannot be undone.')) {
            return self::FAILURE;
        }
        $n = 0;
        foreach (User::where('role', User::ROLE_PASSENGER)->get() as $u) {
            $u->forceFill(['name' => 'Passenger ' . $u->id, 'email' => 'deleted-' . $u->id . '-' . Str::random(6) . '@removed.invalid',
                'password' => Hash::make(Str::random(32)), 'remember_token' => null])->save();
            $n++;
        }
        WaitingIndication::whereNotNull('guest_token')->update(['guest_token' => null]);
        PassengerTrack::query()->delete();
        $this->info("Anonymized $n passenger account(s); guest tokens and passenger tracks removed.");
        return self::SUCCESS;
    }
}
