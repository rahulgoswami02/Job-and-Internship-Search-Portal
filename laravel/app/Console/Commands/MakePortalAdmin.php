<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakePortalAdmin extends Command
{
    protected $signature = 'portal:make-admin {email : Email address of an existing account}';

    protected $description = 'Grant portal administration access to an existing account.';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('No account exists with that email address.');

            return self::FAILURE;
        }

        $user->is_admin = true;
        $user->save();
        $this->info("Portal administration enabled for {$user->email}.");

        return self::SUCCESS;
    }
}
