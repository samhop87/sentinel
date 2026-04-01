<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SentinelCreateAdminCommand extends Command
{
    protected $signature = 'sentinel:create-admin {name} {email} {password}';

    protected $description = 'Create or update the single Sentinel admin account.';

    public function handle(): int
    {
        User::updateOrCreate(
            ['email' => $this->argument('email')],
            [
                'name' => $this->argument('name'),
                'password' => Hash::make($this->argument('password')),
            ],
        );

        $this->info('Admin account is ready.');

        return self::SUCCESS;
    }
}
